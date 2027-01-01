<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Record;

use JoomCoder\Component\Joomcck\Administrator\Access\AccessDenied;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Arrangement;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use JoomCoder\Component\Joomcck\Administrator\Structure\TypeDefinition;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/** Which form of a content type somebody gets. The page asks here, and saving asks again. */
final class FormChoice
{
    public function __construct(private readonly StructureRepository $structure)
    {
    }

    /**
     * The first form that fits this person, or the main form. Another one has to be open for links, and fit too: nobody
     * gets around a form by changing the address.
     *
     * @param string $wanted The alias of a form somebody asked for
     */
    public function of(AppDefinition $app, TypeDefinition $type, bool $isNew, User $user, string $wanted = ''): Arrangement
    {
        $forms = $this->structure->formsOf($type->id);
        $own   = $forms[0];

        foreach ($forms as $form) {
            if (!$form->isMain() && !$this->isByLink($form) && $this->fits($form, $app, $isNew, $user)) {
                $own = $form;
                break;
            }
        }

        if ($wanted === '' || $wanted === $own->alias) {
            return $own;
        }

        $form = $this->structure->form($type->id, $wanted);

        if ($form === null) {
            throw new \RuntimeException(Text::_('COM_JOOMCCK_ERROR_NOT_FOUND'), 404);
        }

        if (!$this->isByLink($form) || !$this->fits($form, $app, $isNew, $user)) {
            throw new AccessDenied();
        }

        return $form;
    }

    /**
     * The form somebody has now, for their next new record or for changing the one they just made.
     *
     * @return string Its alias when a link can open it there, or '' for the one they get by themselves
     */
    public function again(AppDefinition $app, TypeDefinition $type, bool $isNew, User $user, string $alias): string
    {
        $form = $alias === '' ? null : $this->structure->form($type->id, $alias);

        return $form !== null && $this->isByLink($form) && $this->fits($form, $app, $isNew, $user) ? $alias : '';
    }

    private function isByLink(Arrangement $form): bool
    {
        return (int) $form->params->get('by_link', 0) === 1;
    }

    private function fits(Arrangement $form, AppDefinition $app, bool $isNew, User $user): bool
    {
        $apps   = array_map('intval', (array) $form->params->get('apps', []));
        $groups = array_map('intval', (array) $form->params->get('groups', []));

        return $form->state === 1
            && \in_array((string) $form->params->get('uses', ''), ['', $isNew ? 'new' : 'edit'], true)
            && ($apps === [] || \in_array($app->id, $apps, true))
            && ($groups === [] || array_intersect($groups, $user->getAuthorisedGroups()) !== []);
    }
}
