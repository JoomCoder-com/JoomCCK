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
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Form\SpamCheck;
use JoomCoder\Component\Joomcck\Administrator\Record\Record;
use JoomCoder\Component\Joomcck\Administrator\Record\Tag;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\TypeDefinition;
use Joomla\CMS\Editor\Editor;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormFactoryInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/** Everything a page needs to show a form: the questions, where it is sent, the texts, and Joomla's own parts. */
final class FormPage
{
    private const TEXTS = [
        'add'      => 'COM_JOOMCCK_FORM_ADD',
        'alt'      => 'COM_JOOMCCK_FORM_ALT',
        'busy'     => 'COM_JOOMCCK_FORM_BUSY',
        'cancel'   => 'JCANCEL',
        'choose'   => 'COM_JOOMCCK_FORM_CHOOSE',
        'chosen'   => 'COM_JOOMCCK_FORM_CHOSEN',
        'clear'    => 'COM_JOOMCCK_FORM_CLEAR',
        'down'     => 'COM_JOOMCCK_FORM_DOWN',
        'entry'    => 'COM_JOOMCCK_FORM_ENTRY',
        'failed'   => 'COM_JOOMCCK_FORM_FAILED',
        'found'    => 'COM_JOOMCCK_FORM_FOUND',
        'letters'  => 'COM_JOOMCCK_FORM_LETTERS',
        'new'      => 'COM_JOOMCCK_FORM_NEW',
        'none'     => 'COM_JOOMCCK_FORM_NONE',
        'remove'   => 'COM_JOOMCCK_FORM_REMOVE',
        'required' => 'COM_JOOMCCK_FORM_REQUIRED',
        'fill'     => 'COM_JOOMCCK_ERROR_REQUIRED',
        'save'     => 'JSAVE',
        'search'   => 'COM_JOOMCCK_FORM_SEARCH',
        'up'       => 'COM_JOOMCCK_FORM_UP',
        'wrong'    => 'COM_JOOMCCK_FORM_WRONG',
    ];

    private const FILE_TEXTS = [
        'fileLink'    => 'COM_JOOMCCK_FILE_ADD_LINK',
        'fileCheck'   => 'COM_JOOMCCK_FILE_CHECK',
        'fileOne'     => 'COM_JOOMCCK_FILE_CHOOSE',
        'fileMany'    => 'COM_JOOMCCK_FILE_CHOOSE_MANY',
        'fileDone'    => 'COM_JOOMCCK_FILE_DONE',
        'fileDrop'    => 'COM_JOOMCCK_FILE_DROP',
        'fileEnding'  => 'COM_JOOMCCK_FILE_ENDING',
        'fileHint'    => 'COM_JOOMCCK_FILE_HINT',
        'fileMost'    => 'COM_JOOMCCK_FILE_HINT_MOST',
        'fileUrl'     => 'COM_JOOMCCK_FILE_LINK',
        'fileFull'    => 'COM_JOOMCCK_FILE_MOST_REACHED',
        'fileFailed'  => 'COM_JOOMCCK_FILE_NOT_ARRIVED',
        'fileRemoved' => 'COM_JOOMCCK_FILE_REMOVED',
        'fileText'    => 'COM_JOOMCCK_FILE_TEXT',
        'fileTitle'   => 'COM_JOOMCCK_FILE_TITLE',
        'fileLarge'   => 'COM_JOOMCCK_FILE_TOO_LARGE',
        'fileWait'    => 'COM_JOOMCCK_FILE_WAIT',
    ];

    /** @var array<string, string> What Joomla draws, by the path of the input */
    private array $drawn = [];

    /** @var array<string, string> Path of an input => the script that draws it in place of ours */
    private array $scripts = [];

    /**
     * @param array<string, int> $send   Sent along, to say what the form is about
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
            $this->scripts[$path] = $component->scripts()->input($app, $input->is) ?: $this->media($input->moduleFile());

            $this->drawn[$path] = match ($input->is) {
                'editor'  => $this->editor($input, $path),
                'media'   => $this->picker($input, $path),
                'captcha' => SpamCheck::html('captcha', self::id($path)),
                default   => '',
            };
        }
    }

    /** The form of a record knows more: what each upload is, and which tags there are. */
    public static function ofRecord(JoomcckComponent $component, User $user, AppDefinition $app, TypeDefinition $type, ?Record $record, Form $form, string $cancel): self
    {
        $send = ['app_id' => $app->id, 'type_id' => $type->id, 'id' => $record->id ?? 0];
        $page = new self($component, $user, $app, $form, 'record.save', $send, $cancel);

        foreach ($component->recordForms()->editableFields($type, $user, $record === null) as $field) {
            $path  = 'fields.' . $field->name;
            $input = $form->input($path);

            if ($input !== null) {
                $page->scripts[$path] = $component->scripts()->input($app, $input->is, $field->name, $field->fieldType) ?: $page->media($input->moduleFile());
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

    /** For the script of the form, in a tag that browsers do not run; and what Joomla draws, for it to put in its place. */
    public function data(): string
    {
        $parts   = $this->component->scripts()->parts($this->app);
        $scripts = array_filter($this->scripts, 'strlen');
        $assets  = Factory::getApplication()->getDocument()->getWebAssetManager();
        $assets->useScript('com_joomcck.site');

        // The names an own script imports Vue and our tools by.
        if ($parts !== [] || $scripts !== []) {
            $assets->useScript('@joomcck/vue')->useScript('@joomcck/forms');
        }

        $texts = array_map(Text::_(...), self::TEXTS + (array_filter($this->form->inputs, static fn (Input $input) => $input->is === 'files') ? self::FILE_TEXTS : []));
        $json  = json_encode([
            'form'    => $this->form,
            'send'    => ['url' => $this->url($this->task), 'token' => Session::getFormToken(), 'with' => $this->send],
            'cancel'  => $this->cancel,
            'parts'   => (object) $parts,
            'scripts' => (object) $scripts,
            'texts'   => $texts,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE);

        $html = '<script type="application/json" data-jcck-data>' . $json . '</script>';

        foreach (array_filter($this->drawn, 'strlen') as $path => $drawn) {
            $html .= '<template data-jcck-drawn="' . htmlspecialchars($path, ENT_QUOTES, 'UTF-8') . '">' . $drawn . '</template>';
        }

        return $html;
    }

    /** The id an input has on the page. */
    public static function id(string $path): string
    {
        return 'jcck-' . strtr($path, '.', '-');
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
            self::id($path),
            htmlspecialchars((string) $this->form->value($path), ENT_COMPAT, 'UTF-8'),
            '100%',
            (string) $input->prop('height', 300),
            60,
            15,
            $input->prop('buttons') ? ['pagebreak', 'readmore'] : false,
            self::id($path),
            'com_joomcck',
            (int) $this->user->id
        );
    }

    /** Joomla's media manager. Its button and window only come with a field of Joomla. */
    private function picker(Input $input, string $path): string
    {
        $value = (array) $this->form->value($path);
        $xml   = new \SimpleXMLElement('<form><field type="media" preview="true"/></form>');

        $xml->field['name']      = self::id($path);
        $xml->field['directory'] = (string) $input->prop('folder', '');

        $form = Factory::getContainer()->get(FormFactoryInterface::class)->createForm('com_joomcck.' . self::id($path));
        $form->load($xml);
        $form->setValue(self::id($path), null, $value['imagefile'] ?? '');

        return $form->getInput(self::id($path));
    }

    private function media(string $file): string
    {
        return $file === '' ? '' : Uri::root(true) . '/media/' . $file . (is_file(JPATH_ROOT . '/media/' . $file) ? '?' . filemtime(JPATH_ROOT . '/media/' . $file) : '');
    }

    private function url(string $task): string
    {
        return Route::_('index.php?option=com_joomcck&task=' . $task . '&format=json', false);
    }
}
