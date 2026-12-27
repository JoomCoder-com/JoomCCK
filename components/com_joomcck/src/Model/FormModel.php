<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Model;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Form\Form;
use JoomCoder\Component\Joomcck\Administrator\Record\Record;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\FormDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\TypeDefinition;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

\defined('_JEXEC') or die;

class FormModel extends BaseDatabaseModel
{
    /**
     * What is being filled in. For an existing record its own App and type count, never the ones in the request.
     *
     * @return array{AppDefinition, TypeDefinition, ?Record}
     */
    public function getSubject(): array
    {
        $cms       = Factory::getApplication();
        $input     = $cms->getInput();
        $user      = $cms->getIdentity();
        $component = $cms->bootComponent('com_joomcck');
        $record    = null;
        $appId     = $input->getInt('app_id', 0);
        $typeId    = $input->getInt('type_id', 0);

        if ($input->getInt('id', 0) > 0) {
            $record = $component->finder()->find($input->getInt('id', 0), $user);
            $appId  = $record?->appId ?? 0;
            $typeId = $record?->typeId ?? 0;
        }

        $app  = $component->structure()->app($appId);
        $type = $component->structure()->type($typeId);

        // No type in the address: take the only one there is, or the only one this person may add.
        if ($typeId === 0 && $app !== null) {
            $types = $component->structure()->typesOf($app);
            $mine  = array_filter(
                $types,
                static fn ($type) => $component->policy()->can($user, Ability::CreateRecord, $app, $type)
            );
            $types = $mine ?: $types;
            $type  = \count($types) === 1 ? reset($types) : null;
        }

        if ($app === null || $type === null) {
            throw new \RuntimeException(Text::_('COM_JOOMCCK_ERROR_NOT_FOUND'), 404);
        }

        $component->policy()->demand($user, $record ? Ability::EditRecord : Ability::CreateRecord, $app, $type, $record);

        return [$app, $type, $record];
    }

    /** The form this person gets. A link or a menu item can ask for another one. */
    public function getDefinition(): FormDefinition
    {
        $cms                   = Factory::getApplication();
        [$app, $type, $record] = $this->getSubject();

        return $cms->bootComponent('com_joomcck')->formChoice()->of($app, $type, $record === null, $cms->getIdentity(), $this->getWanted());
    }

    /** @return string The alias of a form somebody asked for, or '' */
    public function getWanted(): string
    {
        return Factory::getApplication()->getInput()->getCmd('form', '');
    }

    public function getForm(): Form
    {
        $cms                   = Factory::getApplication();
        [$app, $type, $record] = $this->getSubject();

        return $cms->bootComponent('com_joomcck')->recordForms()->build(
            $app,
            $type,
            $this->getDefinition(),
            $record,
            $cms->getIdentity(),
            $cms->getInput()->getInt('category_id', 0)
        );
    }
}
