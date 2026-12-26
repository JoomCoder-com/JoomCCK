<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\View\Records;

use JoomCoder\Component\Joomcck\Administrator\Record\Criteria;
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
        $listed   = $model->hasList();
        $result   = $listed ? $model->getResult() : ['items' => [], 'total' => 0];
        $tags     = $model->getTags();
        $this->ui = new Ui($cms->bootComponent('com_joomcck'), $app, $cms->getIdentity(), $category);

        $pagination = new Pagination($result['total'], $criteria->start, $criteria->limit);

        foreach ($this->linkParams($criteria, $tags) as $name => $value) {
            $pagination->setAdditionalUrlParam($name, $value);
        }

        $this->data = [
            'ui'         => $this->ui,
            'app'        => $app,
            'category'   => $category,
            'listed'     => $listed,
            'records'    => $result['items'],
            'total'      => $result['total'],
            'criteria'   => $criteria,
            'tags'       => $tags,
            'pagination' => $pagination,
        ];

        $document = $this->getDocument();
        $menu     = $cms->getMenu()->getActive();
        $own      = $menu?->component === 'com_joomcck' && ($menu->query['view'] ?? '') === $this->getName()
            && (int) ($menu->query[$category ? 'id' : 'app_id'] ?? 0) === ($category ?? $app)->id;
        $document->setTitle($own && $menu->getParams()->get('page_title') ? $menu->getParams()->get('page_title') : ($category ?? $app)->title);

        if ($category !== null) {
            $this->describe($category);
        }

        if ($tags !== []) {
            $document->setTitle(implode(', ', array_map(static fn (Tag $tag) => $tag->title, $tags)) . ' - ' . ($category ?? $app)->title);
        }

        if (\count($tags) === 1 && $criteria->start === 0) {
            $cms->bootComponent('com_joomcck')->tags()->countHit($tags[0]->id);
        }

        Breadcrumbs::add($this->ui, $category);

        $document->getWebAssetManager()->getRegistry()->addExtensionRegistryFile('com_joomcck');
        $document->getWebAssetManager()->useStyle('com_joomcck.site')->useScript('com_joomcck.site');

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

    /**
     * What a page link carries: this App, and the search, order and filters it really has. Joomla decodes
     * the address once while it builds the link, so the values are encoded here first.
     *
     * @param Tag[] $tags
     */
    private function linkParams(Criteria $criteria, array $tags): array
    {
        $app    = $this->ui->app;
        $params = ['option' => 'com_joomcck', 'view' => 'records', 'app_id' => $app->id . ':' . $app->alias];

        if ($category = $this->ui->category) {
            $params = ['view' => 'category', 'id' => $category->id . ':' . $category->alias] + $params;
        }

        $sorts  = ['newest', 'oldest', 'title'];

        foreach ($this->ui->sortable() as $field) {
            array_push($sorts, $field->name . '.asc', $field->name . '.desc');
        }

        if ($criteria->search !== '') {
            $params['q'] = rawurlencode($criteria->search);
        }

        if ($tags !== []) {
            $params['tag'] = rawurlencode(implode(',', array_map(static fn (Tag $tag) => $tag->slug(), $tags)));
        }

        if (\in_array($criteria->sort, $sorts, true) && $criteria->sort !== ($category?->setting('sort') ?: $app->params->get('sort', 'newest'))) {
            $params['sort'] = $criteria->sort;
        }

        foreach ($this->ui->filters() as $field) {
            foreach (array_filter((array) ($criteria->filters[$field->name] ?? []), 'is_scalar') as $key => $part) {
                if ((string) $part !== '') {
                    $params['filter'][$field->name][$key] = rawurlencode((string) $part);
                }
            }
        }

        return $params;
    }
}
