<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\View\Records;

use JoomCoder\Component\Joomcck\Administrator\Filter\Chosen;
use JoomCoder\Component\Joomcck\Administrator\Record\Tag;
use JoomCoder\Component\Joomcck\Administrator\Structure\Category;
use JoomCoder\Component\Joomcck\Site\Helper\Breadcrumbs;
use JoomCoder\Component\Joomcck\Site\Helper\Ui;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Pagination\Pagination;

\defined('_JEXEC') or die;

class HtmlView extends BaseHtmlView
{
    protected Ui $ui;

    protected array $data = [];

    public function display($tpl = null)
    {
        $cms      = Factory::getApplication();
        $model    = $this->getModel();
        $app      = $model->getApp();
        $category = $model->getCategory();
        $criteria = $model->getCriteria();
        $chosen   = $model->getChosen();
        $listed   = $model->hasList();
        $result   = $listed ? $model->getResult() : ['items' => [], 'total' => 0];
        $tags     = $model->getTags();
        $this->ui = new Ui($cms->bootComponent('com_joomcck'), $app, $cms->getIdentity(), $category, $this->address());

        $pagination = new Pagination($result['total'], $criteria->start, $criteria->limit);

        foreach ($this->linkParams($chosen) as $name => $value) {
            $pagination->setAdditionalUrlParam($name, $value);
        }

        $this->data = [
            'ui'         => $this->ui,
            'app'        => $app,
            'category'   => $category,
            'listed'     => $listed,
            'records'    => $result['items'],
            'total'      => $result['total'],
            'chosen'     => $chosen,
            'tags'       => $tags,
            'pagination' => $pagination,
        ] + $this->extraData();

        $document = $this->getDocument();
        $menu     = $cms->getMenu()->getActive();
        $title    = $this->title();
        $document->setTitle($this->isOwnPage($menu) && $menu->getParams()->get('page_title') ? $menu->getParams()->get('page_title') : $title);

        if ($category !== null) {
            $this->describe($category);
        }

        if ($tags !== []) {
            $document->setTitle(implode(', ', array_map(static fn (Tag $tag) => $tag->title, $tags)) . ' - ' . $title);
        }

        if (\count($tags) === 1 && $criteria->start === 0) {
            $cms->bootComponent('com_joomcck')->tags()->countHit($tags[0]->id);
        }

        Breadcrumbs::add($this->ui, $category);

        $cms->bootComponent('com_joomcck')->themes()->apply($document, $app);
        $document->getWebAssetManager()->useScript('com_joomcck.site');

        parent::display($tpl);
    }

    private function describe(Category $category): void
    {
        $document = $this->getDocument();
        $text     = Factory::getApplication()->bootComponent('com_joomcck')->structure()->categoryTexts([$category->id])[$category->id];
        $document->addHeadLink($this->ui->listUrl(), 'canonical');

        if (trim((string) $text->metadesc) !== '') {
            $document->setDescription($text->metadesc);
        }

        foreach (['keywords', 'author', 'robots'] as $name) {
            if (trim((string) $category->setting('meta_' . $name)) !== '') {
                $document->setMetaData($name, (string) $category->setting('meta_' . $name));
            }
        }
    }

    /** What else the layout of the page needs. */
    protected function extraData(): array
    {
        return [];
    }

    /** The address of the page when it is not that of the App or category. */
    protected function address(): string
    {
        return '';
    }

    protected function title(): string
    {
        return ($this->ui->category ?? $this->ui->app)->title;
    }

    /** Is the menu item that is open there for just this page? */
    protected function isOwnPage(?object $menu): bool
    {
        $category = $this->ui->category;

        return $menu?->component === 'com_joomcck' && ($menu->query['view'] ?? '') === $this->getName()
            && (int) ($menu->query[$category ? 'id' : 'app_id'] ?? 0) === ($category ?? $this->ui->app)->id;
    }

    /** @return array<string, string> What leads to this page, without any choices */
    protected function pageParams(): array
    {
        $app = $this->ui->app;

        return ($category = $this->ui->category)
            ? ['view' => 'category', 'id' => $category->id . ':' . $category->alias, 'app_id' => $app->id . ':' . $app->alias]
            : ['view' => 'records', 'app_id' => $app->id . ':' . $app->alias];
    }

    /** What the link to another page carries. Joomla decodes an address once while it builds it, so this is encoded first. */
    private function linkParams(Chosen $chosen): array
    {
        $query = $chosen->query();
        array_walk_recursive($query, static function (string &$value): void {
            $value = rawurlencode($value);
        });

        return ['option' => 'com_joomcck'] + $this->pageParams() + $query;
    }
}
