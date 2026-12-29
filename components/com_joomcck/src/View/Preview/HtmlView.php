<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\View\Preview;

use JoomCoder\Component\Joomcck\Administrator\Form\Block;
use JoomCoder\Component\Joomcck\Administrator\Form\Form;
use JoomCoder\Component\Joomcck\Administrator\Form\FormTexts;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Site\Helper\FormPage;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/**
 * A page with the look of an App, for the frames in the management app. For the form builder it is empty, and is told
 * what to draw, so it shows nothing about the App to anybody else; the theme editor gets examples (layout "theme").
 */
class HtmlView extends BaseHtmlView
{
    /** What the parts of a form say, in the language of the website. */
    protected string $texts = '';

    /** For a set of filters: where this page gets its HTML. */
    protected string $address = '';

    /** For the theme editor: a small form with a bit of everything. */
    protected ?FormPage $page = null;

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

        if ($this->getLayout() === 'theme') {
            // There is no such task: whatever somebody sends from here, nothing happens with it.
            $this->page = new FormPage($component, $cms->getIdentity(), null, self::examples(), 'preview.nothing', [], Uri::root());
        } elseif ($this->getLayout() !== 'filters') {
            $document->getWebAssetManager()->useScript('@joomcck/vue')->useScript('@joomcck/forms');
        }

        parent::display($tpl);
    }

    private static function examples(): Form
    {
        $choices = [];

        foreach (['a', 'b', 'c'] as $i => $letter) {
            $choices[$letter] = Text::sprintf('COM_JOOMCCK_SAMPLE_CHOICE', $i + 1);
        }

        return (new Form(
            Block::box(
                Text::_('COM_JOOMCCK_SAMPLE_FORM'),
                Input::text('name')->label(Text::_('COM_JOOMCCK_SAMPLE_QUESTION'))->help(Text::_('COM_JOOMCCK_SAMPLE_HELP'))->required()->max(80),
                Input::email('email')->label(Text::_('JGLOBAL_EMAIL')),
                Block::row(
                    Input::menu('menu')->label(Text::_('COM_JOOMCCK_SAMPLE_MENU'))->options($choices),
                    Input::text('hint')->label(Text::_('COM_JOOMCCK_SAMPLE_QUESTION'))->placeholder(Text::_('COM_JOOMCCK_SAMPLE_HINT'))
                ),
                Input::choice('one')->label(Text::_('COM_JOOMCCK_SAMPLE_BUTTONS'))->look('buttons')->options($choices)->default('a'),
                Input::choice('many')->label(Text::_('COM_JOOMCCK_SAMPLE_CHOICES'))->multiple()->options($choices),
                Input::toggle('switch', true)->label(Text::_('COM_JOOMCCK_SAMPLE_SWITCH')),
                Input::textarea('text')->label(Text::_('COM_JOOMCCK_BLOCK_TEXT'))
            )
        ))->fill(['name' => Text::_('COM_JOOMCCK_SAMPLE_ANSWER'), 'email' => 'name@', 'many' => ['b']]);
    }
}
