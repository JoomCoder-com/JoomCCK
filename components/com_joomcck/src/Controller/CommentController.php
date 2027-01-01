<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Controller;

use JoomCoder\Component\Joomcck\Administrator\Record\Comment;
use JoomCoder\Component\Joomcck\Administrator\Record\CommentSaver;
use JoomCoder\Component\Joomcck\Administrator\Record\InvalidRecord;
use JoomCoder\Component\Joomcck\Administrator\Record\Record;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Site\Helper\CommentViews;
use JoomCoder\Component\Joomcck\Site\Helper\RouteHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/** Everything people do with comments. Each task works for the script of the page, and for a plain form without one. */
class CommentController extends BaseController
{
    use AnswersJson;

    /** Writes a comment or an answer, or changes one. */
    public function save(): void
    {
        $typed = $this->isScript()
            ? ['captcha' => $this->input->post->get('captcha', '', 'raw')] + (array) json_decode($this->input->post->get('data', '', 'raw'), true, 8)
            : $this->input->post->get('comment', [], 'array');

        $this->run(function (AppDefinition $app, Record $record, CommentSaver $saver, User $user) use ($typed): array {
            $comment = $this->comment($app, $record, 'edit');
            $parent  = $this->comment($app, $record, 'answer');
            $written = $comment === null
                ? $saver->write($app, $record, $parent, $typed, $user)
                : ['id' => $comment->id, 'state' => $saver->change($app, $record, $comment, $typed, $user)];

            if ($user->guest) {
                $this->app->setUserState(CommentViews::GUEST, array_filter(array_intersect_key($typed, ['name' => 1, 'email' => 1]), 'is_string'));
            }

            return [$written['id'], match (true) {
                $written['state'] === Comment::HIDDEN && $comment?->state !== Comment::HIDDEN => 'COM_JOOMCCK_COMMENT_WAITS',
                $comment === null                                                            => 'COM_JOOMCCK_COMMENT_SAVED',
                default                                                                      => 'COM_JOOMCCK_SAVED',
            }];
        }, $typed);
    }

    public function remove(): void
    {
        $this->run(function (AppDefinition $app, Record $record, CommentSaver $saver, User $user): array {
            $comment = $this->demandComment($app, $record);
            $saver->remove($app, $record, $comment, $user);

            return [$comment->parentId, 'COM_JOOMCCK_COMMENT_REMOVED'];
        });
    }

    /** Publishes a comment or takes it down. */
    public function state(): void
    {
        $this->run(function (AppDefinition $app, Record $record, CommentSaver $saver, User $user): array {
            $comment = $this->demandComment($app, $record);
            $publish = $this->input->post->getInt('publish', 0) === 1;
            $saver->setState($app, $record, $comment, $publish, $user);

            return [$comment->id, $publish ? 'COM_JOOMCCK_COMMENT_PUBLISHED' : 'COM_JOOMCCK_COMMENT_HIDDEN'];
        });
    }

    /** Closes the comments of a record, or opens them again. */
    public function close(): void
    {
        $this->run(function (AppDefinition $app, Record $record, CommentSaver $saver, User $user): array {
            $close = $this->input->post->getInt('close', 0) === 1;
            $saver->close($app, $record, $close, $user);

            return [0, $close ? 'COM_JOOMCCK_COMMENTS_CLOSED' : 'COM_JOOMCCK_COMMENTS_OPENED'];
        });
    }

    /** What somebody thinks of a comment. */
    public function vote(): void
    {
        $this->run(function (AppDefinition $app, Record $record, CommentSaver $saver, User $user): array {
            $comment = $this->demandComment($app, $record);
            $saver->vote($app, $record, $comment, $this->input->post->getInt('value', 0), $user);

            return [$comment->id, ''];
        });
    }

    private function isScript(): bool
    {
        return $this->input->getCmd('format', '') === 'json';
    }

    /**
     * Does something with the comments of a record. A script hears what became of it, and without one the next page opens.
     *
     * @param callable(AppDefinition, Record, CommentSaver, User): array{int, string} $work  Returns the comment people go to, or 0, and what they are told
     * @param array<string, mixed>|null                                               $typed What is not lost when it is refused
     */
    private function run(callable $work, ?array $typed = null): void
    {
        $user = $this->app->getIdentity();
        $do   = function (AppDefinition $app, Record $record) use ($work, $user): string {
            [$id, $text] = $work($app, $record, $this->app->bootComponent('com_joomcck')->commentSaver(), $user);

            if ($text !== '') {
                $this->app->enqueueMessage(Text::_($text));
            }

            return $this->addressOf($app, $record, $id);
        };

        if ($this->isScript()) {
            $this->demandToken();
            $this->attempt(function () use ($do): never {
                try {
                    $url = $do(...$this->subject());
                } catch (InvalidRecord $error) {
                    $this->answer(422, ['errors' => $error->errors]);
                }

                $this->keepMessages();
                $this->answer(200, ['data' => ['url' => $url, 'text' => implode(' ', array_column($this->app->getMessageQueue(), 'message'))]]);
            });
        }

        $isFresh        = $this->checkToken('post', false);
        [$app, $record] = $this->subject();

        try {
            // The page may have been open for hours.
            $this->setRedirect($isFresh ? $do($app, $record) : throw new InvalidRecord([Text::_('COM_JOOMCCK_ERROR_COMMENT_TOKEN')]));
        } catch (InvalidRecord $error) {
            foreach ($error->messages as $text) {
                $this->app->enqueueMessage($text, 'error');
            }

            $this->setRedirect($typed === null ? $this->addressOf($app, $record, $this->input->post->getInt('comment', 0)) : $this->formAgain($app, $record, $typed));
        }
    }

    /** The form once more, with what was typed into it. */
    private function formAgain(AppDefinition $app, Record $record, array $typed): string
    {
        $about = array_filter(['answer' => $this->input->post->getInt('answer', 0), 'edit' => $this->input->post->getInt('edit', 0)]);
        $this->app->setUserState(CommentViews::stateKey($record->id, $about['answer'] ?? 0, $about['edit'] ?? 0), array_filter($typed, 'is_string'));

        return RouteHelper::comments($record, $app, $about, 'jcck-comment-form');
    }

    /** @return array{AppDefinition, Record} */
    private function subject(): array
    {
        $component = $this->app->bootComponent('com_joomcck');
        $record    = $component->finder()->find($this->input->post->getInt('id', 0), $this->app->getIdentity()) ?? throw self::notFound();

        return [$component->structure()->app($record->appId), $record];
    }

    /** The comment a part of the request names, or null when it names none. One that is not for this person is a 404. */
    private function comment(AppDefinition $app, Record $record, string $name): ?Comment
    {
        $id = $this->input->post->getInt($name, 0);

        return $id === 0 ? null : $this->app->bootComponent('com_joomcck')->comments()->find($app, $record, $id, $this->app->getIdentity())
            ?? throw self::notFound();
    }

    private function demandComment(AppDefinition $app, Record $record): Comment
    {
        return $this->comment($app, $record, 'comment') ?? throw self::notFound();
    }

    /** The page with this comment, if it is one this person can read. */
    private function addressOf(AppDefinition $app, Record $record, int $commentId): string
    {
        $isShown = $this->app->bootComponent('com_joomcck')->comments()->find($app, $record, $commentId, $this->app->getIdentity()) !== null;

        return RouteHelper::comments($record, $app, $isShown ? ['comment' => $commentId] : [], $isShown ? 'comment-' . $commentId : 'comments');
    }

    private static function notFound(): \RuntimeException
    {
        return new \RuntimeException(Text::_('COM_JOOMCCK_ERROR_NOT_FOUND'), 404);
    }
}
