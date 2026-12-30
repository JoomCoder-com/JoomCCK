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
use JoomCoder\Component\Joomcck\Administrator\Files\Uploader;
use JoomCoder\Component\Joomcck\Administrator\Form\Form;
use JoomCoder\Component\Joomcck\Administrator\Form\FormTexts;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Form\MediaPicker;
use JoomCoder\Component\Joomcck\Administrator\Form\SpamCheck;
use JoomCoder\Component\Joomcck\Administrator\Layout\ScriptOverrides;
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

    /** @var array<string, string> Path of an input => the script that draws it in place of ours */
    private array $scripts = [];

    /** @var array<string, mixed>|null For the script: where drafts go, and the one there is; null when none are kept */
    private ?array $draft = null;

    /** Where the preview comes from; empty when there is none */
    private string $preview = '';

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
        private readonly array $send,
        private readonly string $cancel
    ) {
        foreach ($form->inputs as $path => $input) {
            $this->scripts[$path] = $component->scripts()->input($app, $input->is) ?: ScriptOverrides::module($input);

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

            if ($input !== null) {
                $page->scripts[$path] = $component->scripts()->input($app, $input->is, $field->name, $field->fieldType) ?: ScriptOverrides::module($input);
                $input->is === 'files' && $page->addFiles($input, $field, $record);
            }
        }

        if (($input = $form->input('tags')) !== null) {
            $choice = $component->tagChoice();
            $input->with('url', Route::_('index.php?option=com_joomcck&task=tags.suggest&format=json&' . http_build_query($send), false))
                ->with('offered', array_map(static fn (Tag $tag) => $tag->title, $choice->offer($app, $user, limit: 30)))
                ->with('isOpen', $choice->mayMake($app, $type, $user))
                ->placeholder(Text::_($choice->mayMake($app, $type, $user) ? 'COM_JOOMCCK_TAGS_TYPE' : 'COM_JOOMCCK_TAGS_CHOOSE'));
        }

        return $page;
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
        $this->draft = ['url' => $this->url('record.draft')];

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
            'send'    => ['url' => $this->url($this->task), 'token' => Session::getFormToken(), 'with' => $this->send],
            'cancel'  => $this->cancel,
            'parts'   => (object) $this->component->scripts()->parts($this->app),
            'scripts' => (object) array_filter($this->scripts, 'strlen'),
            'texts'   => $texts,
        ] + array_filter(['draft' => $this->draft, 'preview' => $this->preview]);
    }

    /** The same for a page: in a tag that browsers do not run; and what Joomla draws, for the script to put in its place. */
    public function data(): string
    {
        $settings = $this->settings();
        $assets   = Factory::getApplication()->getDocument()->getWebAssetManager();
        $assets->useScript('com_joomcck.site');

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
        $files = [];

        foreach ($this->component->recordFiles()->usable($ids, $field->id, $record, $this->user) as $file) {
            $files[$file->id] = [
                'name'  => $file->name,
                'size'  => FileTypes::sizeText($file->size),
                'image' => $type->kind() === FileTypes::PICTURE ? RouteHelper::file('picture', ['id' => $file->id, 'size' => 'form']) : '',
            ];
        }

        $input->with('files', (object) $files)
            ->with('canSend', $this->component->policy()->inLevel($this->user, $type->accessTo('file', $field)))
            ->with('canLink', $type->takesLinks($field) && $this->component->policy()->inLevel($this->user, $type->accessTo('link', $field)))
            ->with('url', $this->url('file.upload'))
            ->with('send', $this->send + ['field_id' => $field->id])
            ->with('part', Uploader::partSize());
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

    private function url(string $task): string
    {
        return Route::_('index.php?option=com_joomcck&task=' . $task . '&format=json', false);
    }
}
