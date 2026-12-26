<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Model;

use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Category;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** The records of one category. The category in the address decides about the App. */
class CategoryModel extends RecordsModel
{
    public function getApp(): AppDefinition
    {
        $structure = Factory::getApplication()->bootComponent('com_joomcck')->structure();
        $category  = $structure->category($this->categoryId());

        return $this->openApp($category === null ? null : $structure->app($category->appId));
    }

    public function getCategory(): Category
    {
        $cms = Factory::getApplication();

        return $cms->bootComponent('com_joomcck')->policy()->viewableCategories($cms->getIdentity(), $this->getApp())->get($this->categoryId())
            ?? throw new \RuntimeException(Text::_('COM_JOOMCCK_ERROR_NOT_FOUND'), 404);
    }

    private function categoryId(): int
    {
        return Factory::getApplication()->getInput()->getInt('id', 0);
    }
}
