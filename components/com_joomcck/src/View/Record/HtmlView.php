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

    /** @var string[] In a preview: the questions whose answers are left out */
    protected array $wrong = [];

    public function display($tpl = null)
    {
        $cms      = Factory::getApplication();
        $record   = $this->getModel()->getRecord();
        $app      = $this->getModel()->getAppOf($record);
        $preview  = $this->getModel()->getPreview();
        $this->ui = new Ui($cms->bootComponent('com_joomcck'), $app, $cms->getIdentity(), isPreview: $preview !== null);

        if ($this->ui->isKnown() && $preview === null) {
            $cms->bootComponent('com_joomcck')->messages()->readAbout((int) $cms->getIdentity()->id, $record->id);
        }

        $this->data  = ['ui' => $this->ui, 'app' => $app, 'record' => $record];
        $this->wrong = $preview->wrong ?? [];

        $document = $this->getDocument();
        $document->setTitle($record->title);

        if ($preview === null) {
            $document->addHeadLink(RouteHelper::record($record, $app), 'canonical');
            Breadcrumbs::add($this->ui, $this->ui->categoriesOf($record)[0] ?? null, $record->title);
        }

        if ($this->ui->commentLayout($record) === 'comments.page' && ($comments = $this->ui->comments($record))->hasFeed()) {
            $escape = static fn (string $text) => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
            // Joomla writes these into the page as they are.
            $document->addHeadLink($escape($comments->feedUrl()), 'alternate', 'rel', ['type' => 'application/rss+xml', 'title' => $escape($comments->title())]);
        }

        if ($record->metadesc !== '') {
            $document->setDescription($record->metadesc);
        }

        if ($record->keywords !== '') {
            $document->setMetaData('keywords', $record->keywords);
        }

        if ($record->state !== 1 || $record->robots !== '') {
            $document->setMetaData('robots', $record->state !== 1 ? 'noindex, nofollow' : $record->robots);
        }

        $cms->bootComponent('com_joomcck')->themes()->apply($document, $app);
        $document->getWebAssetManager()->useScript('com_joomcck.site');

        parent::display($tpl);
    }
}
