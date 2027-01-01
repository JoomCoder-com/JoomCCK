<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Helper;

use JoomCoder\Component\Joomcck\Administrator\Extension\JoomcckComponent;
use JoomCoder\Component\Joomcck\Administrator\Fields\FileField;
use JoomCoder\Component\Joomcck\Administrator\Files\FileTypes;
use JoomCoder\Component\Joomcck\Administrator\Files\StoredFile;
use JoomCoder\Component\Joomcck\Administrator\Files\Uploader;
use JoomCoder\Component\Joomcck\Administrator\Form\Form;
use JoomCoder\Component\Joomcck\Administrator\Form\FormFrame;
use JoomCoder\Component\Joomcck\Administrator\Form\FormTexts;
use JoomCoder\Component\Joomcck\Administrator\Form\Icons;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Form\MediaPicker;
use JoomCoder\Component\Joomcck\Administrator\Form\SpamCheck;
use JoomCoder\Component\Joomcck\Administrator\Record\Draft;
use JoomCoder\Component\Joomcck\Administrator\Record\Record;
use JoomCoder\Component\Joomcck\Administrator\Record\Tag;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\TypeDefinition;
use Joomla\CMS\Editor\Editor;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/** Everything a page needs to show a form: the questions, where it is sent, the texts, and Joomla's own parts. */
final class FormPage
{
    /** @var array<string, string> What Joomla draws, by the path of the input */
    private array $drawn = [];

    /** @var array<string, mixed>|null For the script: where drafts go, and the one there is; null when none are kept */
    private ?array $draft = null;

    /** Where the preview comes from; empty when there is none */
    private string $preview = '';

    /** The own buttons of the form, and where they are; null for Save and Cancel */
    private ?FormFrame $frame = null;

    /** @var array<int, array{is: string, text: string}> The buttons of a form nobody can arrange */
    private array $fixed = [];

    /** @var array<string, bool> Buttons this person can't use here are false */
    private array $works = [];

    /**
     * @param array<string, int|string> $send Sent along, to say what the form is about
     * @param string             $cancel Where people go who do not want to save
     */
    public function __construct(
        private readonly JoomcckComponent $component,
        private readonly User $user,
        public readonly ?AppDefinition $app,
        public readonly Form $form,
        private readonly string $task,
        public readonly array $send,
        private readonly string $cancel
    ) {
        foreach ($form->inputs as $path => $input) {
            $this->drawn[$path] = match ($input->is) {
                'editor'  => $this->editor($input, $path),
                'media'   => MediaPicker::html($input, $form->value($path)),
                'captcha' => SpamCheck::html('captcha', $input->id()),
                default   => '',
            };
        }
    }

    /**
     * The form of a record knows more: what each upload is, and which tags there are.
     *
     * @param string                    $wanted The alias of the form a link asked for, or ''
     * @param array<string, int|string> $after  What only counts when it was saved, such as where people came from
     * @param string                    $task   What takes the answers
     */
    public static function ofRecord(JoomcckComponent $component, User $user, AppDefinition $app, TypeDefinition $type, ?Record $record, Form $form, string $cancel, string $wanted = '', array $after = [], string $task = 'record.save'): self
    {
        $send = ['app_id' => $app->id, 'type_id' => $type->id, 'id' => $record->id ?? 0] + array_filter(['form' => $wanted]);
        $page = new self($component, $user, $app, $form, $task, $send + array_filter($after), $cancel);

        foreach ($component->recordForms()->editableFields($type, $user, $record === null) as $field) {
            $path  = 'fields.' . $field->name;
            $input = $form->input($path);

            if ($input?->is === 'files') {
                $page->addFiles($input, $field, $record);
            }
        }

        if (($input = $form->input('tags')) !== null) {
            $choice = $component->tagChoice();
            $input->with('url', Route::_('index.php?option=com_joomcck&task=tags.suggest&format=json&' . http_build_query($send), false))
                ->with('offered', array_map(static fn (Tag $tag) => $tag->title, $choice->offer($app, $user, limit: 30)))
                ->with('isOpen', $choice->mayMake($app, $type, $user))
                ->placeholder(Text::_($choice->mayMake($app, $type, $user) ? 'COM_JOOMCCK_TAGS_TYPE' : 'COM_JOOMCCK_TAGS_CHOOSE'));
        }

        $form->input('created_by')?->with('url', Route::_('index.php?option=com_joomcck&task=people.suggest&format=json&app_id=' . $app->id, false));

        return $page;
    }

    /** With the buttons somebody chose for this form. */
    public function withButtons(FormFrame $frame, bool $canAdd, bool $isNew, bool $isGuest): self
    {
        $this->frame = $frame;
        // Guests can't come back to a record.
        $this->works = ['copy' => $canAdd && !$isNew, 'another' => $canAdd, 'stay' => !$isGuest];

        return $this;
    }

    /** With one button that says what it does, and a way out when there is one. */
    public function withButton(string $text, bool $canCancel): self
    {
        $this->fixed = [['is' => 'save', 'text' => $text], ...($canCancel ? [['is' => 'cancel', 'text' => '']] : [])];

        return $this;
    }

    /** @return array<int, array{is: string, text: string}> Those that can do something here */
    private function buttons(): array
    {
        if ($this->fixed !== []) {
            return $this->fixed;
        }

        $works = $this->works + ['preview' => $this->preview !== ''];
        $shown = array_values(array_filter($this->frame?->buttons() ?? FormFrame::usual(), static fn (array $button) => $works[$button['is']] ?? true));

        return FormFrame::canSave($shown) ? $shown : [FormFrame::usual()[0], ...$shown];
    }

    /** People can look at the page of the record before they save it. */
    public function offerPreview(): self
    {
        $this->preview = Route::_('index.php?option=com_joomcck&task=record.preview&tmpl=component', false);

        return $this;
    }

    /** What is filled in is kept until it is saved. @param bool $isOpen Is the draft in the form already? */
    public function keepDraft(?Draft $draft, bool $isOpen, ?Record $record): self
    {
        $this->draft = ['url' => RouteHelper::task('record.draft')];

        if ($draft !== null) {
            $here = clone Uri::getInstance();
            $here->setVar('draft', '1');
            $go = $here->toString(['path', 'query']);
            $here->delVar('draft');

            $text = Text::sprintf(
                $record === null ? 'COM_JOOMCCK_DRAFT_NEW' : ($isOpen ? 'COM_JOOMCCK_DRAFT_OPEN' : 'COM_JOOMCCK_DRAFT_FOUND'),
                HTMLHelper::_('date', $draft->modified, Text::_('DATE_FORMAT_LC2'))
            );
            $this->draft['found'] = [
                'text'   => $text . ($record !== null && $record->version !== $draft->version ? ' ' . Text::_('COM_JOOMCCK_DRAFT_OLD') : ''),
                'isOpen' => $isOpen,
                'isNew'  => $record === null,
                'go'     => $go,
                'back'   => $here->toString(['path', 'query']),
            ];
        }

        return $this;
    }

    /** @return array<string, mixed> What the script of the form needs to know */
    public function settings(): array
    {
        $texts = FormTexts::all(array_filter($this->form->inputs, static fn (Input $input) => $input->is === 'files') !== [], $this->draft !== null, $this->preview !== '');

        return [
            'form'    => $this->form,
            'send'    => ['url' => RouteHelper::task($this->task), 'token' => Session::getFormToken(), 'with' => $this->send],
            'cancel'  => $this->cancel,
            'buttons' => $this->buttons(),
            'place'   => $this->frame?->place() ?? FormFrame::PLACES[0],
            'parts'   => (object) $this->component->scripts()->parts($this->app),
            'scripts' => (object) $this->component->scripts()->inputs($this->app, $this->form->inputs),
            'texts'   => $texts,
        ] + array_filter(['draft' => $this->draft, 'preview' => $this->preview]);
    }

    /** The same for a page: in a tag that browsers do not run; and what Joomla draws, for the script to put in its place. */
    public function data(): string
    {
        $settings = $this->settings();
        $assets   = Factory::getApplication()->getDocument()->getWebAssetManager();
        $assets->useScript('com_joomcck.site');

        if (Icons::areIn($this->form->blocks)) {
            $assets->useStyle('com_joomcck.icons');
        }

        // The names an own script imports Vue and our tools by.
        if ((array) $settings['parts'] !== [] || (array) $settings['scripts'] !== []) {
            $assets->useScript('@joomcck/vue')->useScript('@joomcck/forms');
        }

        $json = json_encode($settings, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE);

        $html = '<script type="application/json" data-jcck-data>' . $json . '</script>';

        foreach (array_filter($this->drawn, 'strlen') as $path => $drawn) {
            $html .= '<template data-jcck-drawn="' . htmlspecialchars($path, ENT_QUOTES, 'UTF-8') . '">' . $drawn . '</template>';
        }

        return $html;
    }

    private function addFiles(Input $input, FieldDefinition $field, ?Record $record): void
    {
        /** @var FileField $type */
        $type  = $this->component->fields()->get($field->fieldType);
        $ids   = array_map('intval', array_column((array) $this->form->value($input->path()), 'file'));
        $files = $this->component->recordFiles()->usable($ids, $field->id, $record, $this->user);

        $input->with('canSend', $this->component->policy()->inLevel($this->user, $type->accessTo('file', $field)))
            ->with('canLink', $type->takesLinks($field) && $this->component->policy()->inLevel($this->user, $type->accessTo('link', $field)));
        $this->offerFiles($input, $files, ['field_id' => $field->id], $type->kind() === FileTypes::PICTURE);
    }

    /**
     * @param array<int, StoredFile>    $files Those that are in the form now
     * @param array<string, int|string> $for   What an upload is for
     */
    public function offerFiles(Input $input, array $files, array $for, bool $asPictures = false): self
    {
        $input->with('files', (object) array_map(static fn (StoredFile $file) => [
            'name'  => $file->name,
            'size'  => FileTypes::sizeText($file->size),
            'image' => $asPictures ? RouteHelper::file('picture', ['id' => $file->id, 'size' => 'form']) : '',
        ], $files))
            ->with('url', RouteHelper::task('file.upload'))
            ->with('send', $this->send + $for)
            ->with('part', Uploader::partSize());

        return $this;
    }

    private function editor(Input $input, string $path): string
    {
        $cms = Factory::getApplication();

        return Editor::getInstance((string) $this->user->getParam('editor', $cms->get('editor')))->display(
            $input->id(),
            htmlspecialchars((string) $this->form->value($path), ENT_COMPAT, 'UTF-8'),
            '100%',
            (string) $input->prop('height', 300),
            60,
            15,
            $input->prop('buttons') ? ['pagebreak', 'readmore'] : false,
            $input->id(),
            'com_joomcck',
            (int) $this->user->id
        );
    }
}
