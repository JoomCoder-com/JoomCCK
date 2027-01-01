<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Record;

use JoomCoder\Component\Joomcck\Administrator\Access\Policy;
use JoomCoder\Component\Joomcck\Administrator\Activity\FollowKind;
use JoomCoder\Component\Joomcck\Administrator\Activity\Follows;
use JoomCoder\Component\Joomcck\Administrator\Files\FileTypes;
use JoomCoder\Component\Joomcck\Administrator\Files\UploadRules;
use JoomCoder\Component\Joomcck\Administrator\Form\Form;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Form\SpamCheck;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/** Builds the form of a comment, holding only what this person may fill in. */
final class CommentFormBuilder
{
    public function __construct(
        private readonly Policy $policy,
        private readonly StructureRepository $structure,
        private readonly Follows $follows
    ) {
    }

    /**
     * @param Comment|null $parent  What is answered
     * @param Comment|null $comment What is changed
     */
    public function build(AppDefinition $app, Record $record, ?Comment $parent, ?Comment $comment, User $user): Form
    {
        $rules  = CommentRules::of($this->structure->type($record->typeId));
        $inputs = [];

        if ($user->guest) {
            $inputs[] = Input::text('name')->label(Text::_('COM_JOOMCCK_COMMENT_NAME'))->required()->max(100);
            $inputs[] = Input::email('email')->label(Text::_('JGLOBAL_EMAIL'))->help(Text::_('COM_JOOMCCK_COMMENT_EMAIL_DESC'))->required()->max(255);
        }

        $inputs[] = $this->text($rules);

        // People who can't add files can still take out the ones of their comment.
        if (($comment->files ?? []) !== [] || $this->policy->canAddCommentFiles($user, $record)) {
            $inputs[] = $this->files($rules, $this->policy->canAddCommentFiles($user, $record));
        }

        // Who can read an answer is what the comment above it says. And others wrote their answers for the readers there are now.
        $isOwn = $comment === null ? $parent === null : $comment->parentId === 0 && !$comment->isAnswered && $comment->isBy($user);

        if ($isOwn && $this->policy->canChooseReaders($user, $app, $record)) {
            $inputs[] = $this->readers($user);
        }

        if (($isOwn || ($parent !== null && !$parent->isPrivate)) && $this->policy->canWritePrivateComment($user, $app, $record)) {
            $inputs[] = Input::toggle('private')->label(Text::_('COM_JOOMCCK_COMMENT_PRIVATE'))
                ->help(Text::_($isOwn ? 'COM_JOOMCCK_COMMENT_PRIVATE_DESC' : 'COM_JOOMCCK_COMMENT_PRIVATE_ANSWER_DESC'));
        }

        if ($comment === null && $this->follows->can($user, $app, FollowKind::Record, $record) && !$this->follows->has($user, $app, FollowKind::Record, $record)) {
            $inputs[] = Input::toggle('follow')->label(Text::_('COM_JOOMCCK_COMMENT_FOLLOW'));
        }

        if ($user->guest && SpamCheck::isOn()) {
            $inputs[] = Input::make('captcha', 'captcha')->label(Text::_('JGLOBAL_CAPTCHA'));
        }

        return (new Form(...$inputs))->fill($comment === null ? [] : [
            'text'    => $rules->isRich() ? $comment->text : CommentText::toPlain($comment->text),
            'access'  => (string) $comment->access,
            'private' => $comment->isPrivate ? '1' : '0',
            'files'   => array_map(static fn (int $id) => ['file' => $id], array_keys($comment->files)),
        ]);
    }

    private function text(CommentRules $rules): Input
    {
        $input = $rules->isRich()
            ? Input::editor('text')->with('height', $rules->int('height'))
            // Saving turns what was typed into HTML, so nothing is taken out here.
            : Input::textarea('text', max(2, intdiv($rules->int('height'), 24)))->filter('plain')->max(CommentText::LENGTH);

        return $input->label(Text::_('COM_JOOMCCK_COMMENT'))->required();
    }

    private function files(CommentRules $rules, bool $canAdd): Input
    {
        $uploads = UploadRules::ofComments($rules);

        return Input::files('files')->label(Text::_('COM_JOOMCCK_COMMENT_FILES'))
            ->with('most', $rules->mostFiles())
            ->with('endings', $uploads->endings)
            ->with('bytes', $uploads->bytes)
            ->with('largest', FileTypes::sizeText($uploads->bytes))
            ->with('canSend', $canAdd);
    }

    /** You can only give a view level you have yourself, and the others are none of your business. */
    private function readers(User $user): Input
    {
        $input  = Input::level('access')->label(Text::_('COM_JOOMCCK_COMMENT_ACCESS'))->default(1);
        $levels = array_filter($input->choices(), fn (array $level) => (int) $level['value'] === 1 || $this->policy->inLevel($user, (int) $level['value']));

        return $input->options(array_column($levels, 'text', 'value'));
    }
}
