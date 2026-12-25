<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\View\Records;

use JoomCoder\Component\Joomcck\Administrator\Record\Criteria;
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
        $criteria = $model->getCriteria();
        $result   = $model->getResult();
        $this->ui = new Ui($cms->bootComponent('com_joomcck'), $app, $cms->getIdentity());

        $pagination = new Pagination($result['total'], $criteria->start, $criteria->limit);

        foreach ($this->linkParams($criteria) as $name => $value) {
            $pagination->setAdditionalUrlParam($name, $value);
        }

        $this->data = [
            'ui'         => $this->ui,
            'app'        => $app,
            'records'    => $result['items'],
            'total'      => $result['total'],
            'criteria'   => $criteria,
            'pagination' => $pagination,
        ];

        $document = $this->getDocument();
        $menu     = $cms->getMenu()->getActive();
        $document->setTitle($menu && $menu->getParams()->get('page_title') ? $menu->getParams()->get('page_title') : $app->title);
        $document->getWebAssetManager()->getRegistry()->addExtensionRegistryFile('com_joomcck');
        $document->getWebAssetManager()->useStyle('com_joomcck.site')->useScript('com_joomcck.site');

        parent::display($tpl);
    }

    /**
     * What a page link carries: this App, and the search, order and filters it really has. Joomla decodes
     * the address once while it builds the link, so the values are encoded here first.
     */
    private function linkParams(Criteria $criteria): array
    {
        $app    = $this->ui->app;
        $params = ['option' => 'com_joomcck', 'view' => 'records', 'app_id' => $app->id . ':' . $app->alias];
        $sorts  = ['newest', 'oldest', 'title'];

        foreach ($this->ui->sortable() as $field) {
            array_push($sorts, $field->name . '.asc', $field->name . '.desc');
        }

        if ($criteria->search !== '') {
            $params['q'] = rawurlencode($criteria->search);
        }

        if (\in_array($criteria->sort, $sorts, true) && $criteria->sort !== $app->params->get('sort', 'newest')) {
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
