<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\View\Record;

use JoomCoder\Component\Joomcck\Site\Helper\Breadcrumbs;
use JoomCoder\Component\Joomcck\Site\Helper\RouteHelper;
use JoomCoder\Component\Joomcck\Site\Helper\Ui;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

\defined('_JEXEC') or die;

class HtmlView extends BaseHtmlView
{
    protected Ui $ui;

    protected array $data = [];

    public function display($tpl = null)
    {
        $cms      = Factory::getApplication();
        $record   = $this->getModel()->getRecord();
        $app      = $this->getModel()->getAppOf($record);
        $this->ui = new Ui($cms->bootComponent('com_joomcck'), $app, $cms->getIdentity());

        $this->data = ['ui' => $this->ui, 'app' => $app, 'record' => $record];

        $document = $this->getDocument();
        $document->setTitle($record->title);
        $document->addHeadLink(RouteHelper::record($record, $app), 'canonical');

        if ($record->metadesc !== '') {
            $document->setDescription($record->metadesc);
        }

        if ($record->state !== 1) {
            $document->setMetaData('robots', 'noindex, nofollow');
        }

        Breadcrumbs::add($this->ui, $this->ui->categoriesOf($record)[0] ?? null, $record->title);
        $document->getWebAssetManager()->getRegistry()->addExtensionRegistryFile('com_joomcck');
        $document->getWebAssetManager()->useStyle('com_joomcck.site')->useScript('com_joomcck.site');

        parent::display($tpl);
    }
}
