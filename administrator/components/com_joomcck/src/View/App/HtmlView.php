<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\View\App;

use JoomCoder\Component\Joomcck\Administrator\Access\Ability;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormFactoryInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** The page the Vue management app runs in. */
class HtmlView extends BaseHtmlView
{
    protected array $boot = [];

    public function display($tpl = null)
    {
        $app = Factory::getApplication();

        if ($app->isClient('administrator')) {
            ToolbarHelper::title(Text::_('COM_JOOMCCK'), 'cubes');

            if ($app->getIdentity()->authorise('core.admin', 'com_joomcck')) {
                ToolbarHelper::preferences('com_joomcck');
            }
        }

        $this->boot = self::bootData();
        $this->getDocument()->getWebAssetManager()
            ->getRegistry()->addExtensionRegistryFile('com_joomcck');
        $this->getDocument()->getWebAssetManager()->usePreset('com_joomcck.app');

        if ($this->boot['structure']) {
            $this->loadPicker();
        }

        parent::display($tpl);
    }

    /** The app gets the picture field of Joomla as HTML later; its scripts and texts have to be on the page before that. */
    private function loadPicker(): void
    {
        $form = Factory::getContainer()->get(FormFactoryInterface::class)->createForm('com_joomcck.category');
        $form->loadFile(JPATH_ADMINISTRATOR . '/components/com_joomcck/forms/category.xml');
        $form->getInput('image');
    }

    /** Each client talks to its own API: a site page never calls the backend. */
    public static function bootData(): array
    {
        $app    = Factory::getApplication();
        $policy = $app->bootComponent('com_joomcck')->policy();

        return [
            'api'       => Uri::base(true) . '/index.php?option=com_joomcck&task=api.run&format=json',
            'token'     => Session::getFormToken(),
            'site'      => Uri::root(),
            'structure' => $policy->can($app->getIdentity(), Ability::ManageStructure),
            'tags'      => $policy->can($app->getIdentity(), Ability::ManageTags),
            'comments'  => $policy->can($app->getIdentity(), Ability::ManageComments),
            'upgrade'   => $policy->can($app->getIdentity(), Ability::Upgrade)
                ? $app->bootComponent('com_joomcck')->migrator()->state()
                : 'none',
            'strings'   => self::strings(),
        ];
    }

    /** The texts of the app, in the user's language. */
    private static function strings(): array
    {
        Factory::getApplication()->getLanguage()->load('com_joomcck', JPATH_ADMINISTRATOR . '/components/com_joomcck');

        $file    = JPATH_ADMINISTRATOR . '/components/com_joomcck/language/en-GB/com_joomcck.ini';
        $strings = [];

        foreach (array_keys((array) parse_ini_file($file)) as $key) {
            if (str_starts_with($key, 'COM_JOOMCCK_UI_')) {
                $strings[substr($key, 15)] = Text::_($key);
            }
        }

        return $strings;
    }
}
