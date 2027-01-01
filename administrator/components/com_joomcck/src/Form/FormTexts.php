<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Form;

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** The texts of the parts that draw a form, by the name they use for them. */
final class FormTexts
{
    private const TEXTS = [
        'add'      => 'COM_JOOMCCK_FORM_ADD',
        'alt'      => 'COM_JOOMCCK_FORM_ALT',
        'another'  => 'COM_JOOMCCK_BUTTON_ANOTHER',
        'back'     => 'COM_JOOMCCK_FORM_BACK',
        'busy'     => 'COM_JOOMCCK_FORM_BUSY',
        'cancel'   => 'JCANCEL',
        'choose'   => 'COM_JOOMCCK_FORM_CHOOSE',
        'chosen'   => 'COM_JOOMCCK_FORM_CHOSEN',
        'clear'    => 'COM_JOOMCCK_FORM_CLEAR',
        'copy'     => 'COM_JOOMCCK_BUTTON_COPY',
        'down'     => 'COM_JOOMCCK_FORM_DOWN',
        'empty'    => 'COM_JOOMCCK_FORM_EMPTY',
        'entry'    => 'COM_JOOMCCK_FORM_ENTRY',
        'failed'   => 'COM_JOOMCCK_FORM_FAILED',
        'fill'     => 'COM_JOOMCCK_ERROR_REQUIRED',
        'found'    => 'COM_JOOMCCK_FORM_FOUND',
        'letters'  => 'COM_JOOMCCK_FORM_LETTERS',
        'locked'   => 'COM_JOOMCCK_FORM_LOCKED',
        'new'      => 'COM_JOOMCCK_FORM_NEW',
        'next'     => 'COM_JOOMCCK_FORM_NEXT',
        'none'     => 'COM_JOOMCCK_FORM_NONE',
        'parts'    => 'COM_JOOMCCK_FORM_PARTS',
        'remove'   => 'COM_JOOMCCK_FORM_REMOVE',
        'required' => 'COM_JOOMCCK_FORM_REQUIRED',
        'save'     => 'JSAVE',
        'search'   => 'COM_JOOMCCK_FORM_SEARCH',
        'stay'     => 'COM_JOOMCCK_BUTTON_STAY',
        'step'     => 'COM_JOOMCCK_FORM_STEP',
        'up'       => 'COM_JOOMCCK_FORM_UP',
        'wrong'    => 'COM_JOOMCCK_FORM_WRONG',
        'wrongIn'  => 'COM_JOOMCCK_FORM_WRONG_IN',
    ];

    private const DRAFT_TEXTS = [
        'draftAgain'  => 'COM_JOOMCCK_DRAFT_AGAIN',
        'draftDrop'   => 'COM_JOOMCCK_DRAFT_DROP',
        'draftFailed' => 'COM_JOOMCCK_DRAFT_FAILED',
        'draftGo'     => 'COM_JOOMCCK_DRAFT_GO',
    ];

    private const PREVIEW_TEXTS = [
        'preview'      => 'COM_JOOMCCK_PREVIEW',
        'previewClose' => 'COM_JOOMCCK_VIEWER_CLOSE',
        'previewNote'  => 'COM_JOOMCCK_PREVIEW_NOTE',
    ];

    private const SETTINGS_TEXTS = [
        'languages'        => 'COM_JOOMCCK_LANGUAGES',
        'languagesWritten' => 'COM_JOOMCCK_LANGUAGES_WRITTEN',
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

    /** @return array<string, string> */
    public static function all(bool $withFiles = false, bool $withDrafts = false, bool $withPreview = false): array
    {
        return array_map(Text::_(...), self::TEXTS + ($withFiles ? self::FILE_TEXTS : []) + ($withDrafts ? self::DRAFT_TEXTS : []) + ($withPreview ? self::PREVIEW_TEXTS : []));
    }

    /** @return array<string, string> For the forms with settings in the management app */
    public static function forSettings(): array
    {
        return array_map(Text::_(...), self::TEXTS + self::SETTINGS_TEXTS);
    }
}
