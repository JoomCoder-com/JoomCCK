<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\View\Record;

use JoomCoder\Component\Joomcck\Administrator\Record\Comment;
use JoomCoder\Component\Joomcck\Site\Helper\CommentViews;
use JoomCoder\Component\Joomcck\Site\Helper\RouteHelper;
use JoomCoder\Component\Joomcck\Site\Helper\Ui;
use Joomla\CMS\Document\Feed\FeedItem;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\AbstractView;

\defined('_JEXEC') or die;

/** The newest comments of a record, for a feed reader: RSS or Atom, as Joomla makes them. */
class FeedView extends AbstractView
{
    public function display($tpl = null): void
    {
        $cms       = Factory::getApplication();
        $component = $cms->bootComponent('com_joomcck');
        $record    = $this->getModel()->getRecord();
        $app       = $this->getModel()->getAppOf($record);
        $ui        = new Ui($component, $app, $cms->getIdentity());
        $comments  = $ui->comments($record);

        if ($ui->commentLayout($record) !== 'comments.page' || !$comments->hasFeed()) {
            throw new \RuntimeException(Text::_('COM_JOOMCCK_ERROR_NOT_FOUND'), 404);
        }

        $document = $this->getDocument();
        $document->setTitle($record->title . ' - ' . $comments->title());
        $document->setLink($this->forXml(RouteHelper::record($record, $app)));

        foreach ($component->comments()->newest($app, $record, $cms->getIdentity()) as $comment) {
            $document->addItem($this->item($comments, $comment, $record->title));
        }
    }

    private function item(CommentViews $comments, Comment $comment, string $title): FeedItem
    {
        $item              = new FeedItem();
        $item->title       = $comments->shows('name') ? $comments->name($comment) : $title;
        $item->author      = $comments->shows('name') ? $comments->name($comment) : '';
        $item->link        = $this->forXml($comments->url($comment));
        // Joomla writes it into a part of the file that ends with these three signs.
        $item->description = str_replace(']]>', ']]&gt;', $comments->html($comment));
        $item->date        = $comment->created;

        return $item;
    }

    /** Joomla writes addresses into the file as they are. */
    private function forXml(string $url): string
    {
        return htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
    }
}
