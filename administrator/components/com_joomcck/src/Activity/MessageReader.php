<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Activity;

use JoomCoder\Component\Joomcck\Administrator\Access\People;
use JoomCoder\Component\Joomcck\Administrator\Fields\PlainText;
use JoomCoder\Component\Joomcck\Administrator\Form\Filling;
use JoomCoder\Component\Joomcck\Administrator\Record\AnswerTexts;
use JoomCoder\Component\Joomcck\Administrator\Record\Comment;
use JoomCoder\Component\Joomcck\Administrator\Record\CommentFinder;
use JoomCoder\Component\Joomcck\Administrator\Record\CommentRules;
use JoomCoder\Component\Joomcck\Administrator\Record\Record;
use JoomCoder\Component\Joomcck\Administrator\Record\RecordFinder;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use JoomCoder\Component\Joomcck\Site\Helper\RouteHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/** Puts messages into words, in the language of now. What a person can't see any more is not told any more either. */
final class MessageReader
{
    private const QUOTE = 200;

    public function __construct(
        private readonly StructureRepository $structure,
        private readonly RecordFinder $records,
        private readonly CommentFinder $comments,
        private readonly AnswerTexts $answers,
        private readonly People $people
    ) {
    }

    /**
     * @param Message[] $messages
     *
     * @return ToldMessage[]
     */
    public function tell(array $messages, User $user): array
    {
        $found = $told = [];

        foreach ($messages as $message) {
            $found[$message->recordId] ??= [$this->records->find($message->recordId, $user), $this->records->stored($message->recordId)];
        }

        $names = $this->people->names([...array_column($messages, 'byId'), ...array_map(static fn (array $both) => $both[1]->createdBy ?? 0, $found)]);

        foreach ($messages as $message) {
            [$record, $stored] = $found[$message->recordId];
            $app               = $this->structure->app($message->appId);
            $isOwn             = $stored !== null && ($stored->createdBy === (int) $user->id || $this->isAboutOwnComment($message->what));

            if ($app === null || ($record === null && !$isOwn)) {
                $text   = Text::_('COM_JOOMCCK_MESSAGE_GONE');
                $told[] = new ToldMessage($message, $text, htmlspecialchars($text, ENT_QUOTES, 'UTF-8'), '', '', true);
                continue;
            }

            $comment = $record === null ? null : $this->comments->find($app, $record, $message->commentId, $user, true);
            $url     = match (true) {
                $record === null  => '',
                $comment !== null => RouteHelper::comments($record, $app, ['comment' => $comment->id], 'comment-' . $comment->id),
                default           => RouteHelper::record($record, $app),
            };
            $told[] = $this->inWords($message, $app, $record, $comment, $user, $names + [0 => ''], $names[$stored->createdBy] ?? '', $url);
        }

        return $told;
    }

    /** @param array<int, string> $names */
    private function inWords(Message $message, AppDefinition $app, ?Record $record, ?Comment $comment, User $user, array $names, string $author, string $url): ToldMessage
    {
        $escape  = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        $words   = MessageRules::of($app)->text($message->what);
        $title   = $record->title ?? $message->title;
        $isNamed = !$message->what->isAboutComment() || $record === null || CommentRules::of($this->structure->type($record->typeId))->shows('name');
        $answer  = fn (string $path): string => match ($path) {
            'title'  => $title,
            'app'    => $app->title,
            'user'   => ($isNamed ? ($names[$message->byId] ?? '') ?: $message->byName : '') ?: Text::_('COM_JOOMCCK_SOMEBODY'),
            'author' => $author ?: Text::_('COM_JOOMCCK_SOMEBODY'),
            'stars'  => isset($message->more['stars']) ? number_format((float) $message->more['stars'], fmod((float) $message->more['stars'], 1.0) === 0.0 ? 0 : 1, Text::_('DECIMALS_SEPARATOR'), '') : '',
            default  => $record === null ? '' : $this->answers->of($path, $record, $this->structure, $user),
        };
        $html = Filling::replaced($escape($words), static fn (string $path) => $path === 'title' && $url !== '' ? '<a href="' . $escape($url) . '">' . $escape($title) . '</a>' : $escape($answer($path)));

        return new ToldMessage($message, Filling::replaced($words, $answer), $html, $url, $comment === null ? '' : mb_strimwidth(PlainText::fromHtml($comment->text), 0, self::QUOTE, '…'));
    }

    /** What is only told to who wrote the comment. They read the title of the record when they did. */
    private function isAboutOwnComment(Happening $what): bool
    {
        return \in_array($what, [Happening::CommentApproved, Happening::CommentChanged, Happening::CommentUnpublished, Happening::CommentDeleted, Happening::CommentRated], true);
    }
}
