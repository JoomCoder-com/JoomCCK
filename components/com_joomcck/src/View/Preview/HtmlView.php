<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\View\Preview;

use JoomCoder\Component\Joomcck\Administrator\Form\FormTexts;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/**
 * An empty page with the look of an App. The form builder opens it in a frame and tells it what to draw, so it shows
 * nothing about the App to anybody else.
 */
class HtmlView extends BaseHtmlView
{
    /** What the parts of a form say, in the language of the website. */
    protected string $texts = '';

    /** For a set of filters: where this page gets its HTML. */
    protected string $address = '';

    public function display($tpl = null)
    {
        $cms       = Factory::getApplication();
        $component = $cms->bootComponent('com_joomcck');
        $document  = $this->getDocument();

        $component->loadTexts($cms->getLanguage());
        $this->address = Uri::root() . 'index.php?option=com_joomcck&task=preview.filters&format=raw';
        $this->texts   = json_encode(FormTexts::all(true), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $document->setTitle(Text::_('COM_JOOMCCK_PREVIEW'));
        $document->setMetaData('robots', 'noindex, nofollow');
        $component->themes()->apply($document, $component->structure()->app($cms->getInput()->getInt('app_id', 0)));
        $document->getWebAssetManager()->useScript('com_joomcck.site');

        if ($this->getLayout() !== 'filters') {
            $document->getWebAssetManager()->useScript('@joomcck/vue')->useScript('@joomcck/forms');
        }

        parent::display($tpl);
    }
}
