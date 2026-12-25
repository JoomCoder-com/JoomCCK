<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Model;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use JoomCoder\Component\Joomcck\Administrator\Record\Criteria;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

\defined('_JEXEC') or die;

class RecordsModel extends BaseDatabaseModel
{
    private ?Criteria $criteria = null;

    public function getApp(): AppDefinition
    {
        $cms       = Factory::getApplication();
        $component = $cms->bootComponent('com_joomcck');
        $app       = $component->structure()->app($cms->getInput()->getInt('app_id', 0));

        if ($app === null || !$component->policy()->can($cms->getIdentity(), Ability::ViewApp, $app)) {
            // The same answer for both, so nobody can find out which Apps exist.
            throw new \RuntimeException(Text::_('COM_JOOMCCK_ERROR_NOT_FOUND'), 404);
        }

        return $app;
    }

    public function getCriteria(): Criteria
    {
        if ($this->criteria === null) {
            $input = Factory::getApplication()->getInput();
            $app   = $this->getApp();

            $this->criteria = new Criteria(
                search: (int) $app->params->get('show_search', 1) ? $input->getString('q', '') : '',
                filters: $input->get('filter', [], 'array'),
                sort: $input->getCmd('sort', '') ?: (string) $app->params->get('sort', 'newest'),
                start: max(0, $input->getInt('limitstart', $input->getInt('start', 0))),
                limit: max(1, min(100, (int) $app->params->get('limit', 12))),
                featuredFirst: (bool) $app->params->get('featured_first', 1)
            );
        }

        return $this->criteria;
    }

    /** @return array{items: \JoomCoder\Component\Joomcck\Administrator\Record\Record[], total: int} */
    public function getResult(): array
    {
        $cms = Factory::getApplication();

        return $cms->bootComponent('com_joomcck')->finder()->search($this->getApp(), $cms->getIdentity(), $this->getCriteria());
    }
}
