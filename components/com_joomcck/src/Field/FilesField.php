<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Field;

use JoomCoder\Component\Joomcck\Administrator\Fields\FileField;
use JoomCoder\Component\Joomcck\Administrator\Files\FileTypes;
use JoomCoder\Component\Joomcck\Administrator\Files\Uploader;
use JoomCoder\Component\Joomcck\Site\Helper\RouteHelper;
use JoomCoder\Component\Joomcck\Site\Helper\Ui;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;

\defined('_JEXEC') or die;

/** Upload, sort and describe the files of a record. Its look is the layout "form.files". */
class FilesField extends FormField
{
    protected $type = 'Files';

    /** Only rows, and in them only what a file field reads. */
    public function filter($value, $group = null, ?Registry $input = null)
    {
        // Joomla hands over named rows as an object.
        $value = \is_object($value) ? ArrayHelper::fromObject($value) : $value;
        $rows  = [];

        foreach (\is_array($value) ? $value : [] as $row) {
            if (\is_array($row)) {
                $rows[] = array_filter(array_intersect_key($row, array_flip(['file', 'title', 'text', 'url'])), 'is_scalar');
            }
        }

        return $rows;
    }

    protected function getInput()
    {
        $component = Factory::getApplication()->bootComponent('com_joomcck');
        $user      = Factory::getApplication()->getIdentity();
        $recordId  = (int) $this->getAttribute('record_id');
        $record    = $recordId > 0 ? $component->finder()->find($recordId, $user) : null;
        $app       = $component->structure()->app((int) $this->getAttribute('app_id'));
        $field     = $component->structure()->field((int) $this->getAttribute('field_id'));
        $type      = $field ? $component->fields()->get($field->fieldType) : null;

        if (!$type instanceof FileField) {
            return '';
        }

        // After a mistake in the form the rows come from the browser: names and sizes are always read again.
        $rows  = array_map(
            static fn (array $row) => array_filter($row, 'is_scalar'),
            array_filter(\is_array($this->value) ? $this->value : [], 'is_array')
        );
        $files = $component->recordFiles()->usable(array_map('intval', array_column($rows, 'file')), $field->id, $record, $user);
        $items = [];

        foreach ($rows as $row) {
            $file = $files[(int) ($row['file'] ?? 0)] ?? null;

            if ($file !== null || ($row['url'] ?? '') !== '') {
                $items[] = [
                    'file'  => $file?->id ?? 0,
                    'name'  => $file?->name ?? '',
                    'size'  => $file ? FileTypes::sizeText($file->size) : '',
                    'image' => $file && $type->kind() === FileTypes::PICTURE ? RouteHelper::file('picture', ['id' => $file->id, 'size' => 'form']) : '',
                    'url'   => (string) ($row['url'] ?? ''),
                    'title' => (string) ($row['title'] ?? ''),
                    'text'  => (string) ($row['text'] ?? ''),
                ];
            }
        }

        $endings = $type->endings($field);

        return (new Ui($component, $app, $user))->render('form.files', [
            'id'       => $this->id,
            'name'     => $this->name,
            'field'    => $field,
            'items'    => $items,
            'endings'  => $endings,
            'most'     => $type->most($field),
            'largest'  => FileTypes::sizeText($type->mostBytes($field)),
            'titles'   => (int) $field->params->get('titles', 0) === 1,
            'texts'    => (int) $field->params->get('texts', 0) === 1,
            'moves'    => $type->isMultiple($field) && $field->params->get('sort', 'manual') === 'manual',
            'canSend'  => $component->policy()->inLevel($user, $type->accessTo('file', $field)),
            'canLink'  => $type->takesLinks($field) && $component->policy()->inLevel($user, $type->accessTo('link', $field)),
            // For the script.
            'settings' => [
                'url'     => Route::_('index.php?option=com_joomcck&task=file.upload&format=json', false),
                'token'   => Session::getFormToken(),
                'send'    => ['app_id' => $app->id, 'type_id' => $field->typeId, 'field_id' => $field->id, 'id' => $recordId],
                'most'    => $type->most($field),
                'bytes'   => $type->mostBytes($field),
                'endings' => $endings,
                'part'    => Uploader::partSize(),
            ],
        ]);
    }
}
