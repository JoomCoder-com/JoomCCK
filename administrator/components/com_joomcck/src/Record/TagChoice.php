<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Record;

use JoomCoder\Component\Joomcck\Administrator\Access\Policy;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\TypeDefinition;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/** Which tags a person may put on a record. The form offers them, and saving checks them again. */
final class TagChoice
{
    public function __construct(
        private readonly TagStore $store,
        private readonly RecordFinder $finder,
        private readonly Policy $policy
    ) {
    }

    /** May this person use words that are no tag yet? */
    public function mayMake(AppDefinition $app, TypeDefinition $type, User $user): bool
    {
        return (int) $type->params->get('tags_new', 1) === 1 || $this->policy->looksAfter($user, $app);
    }

    /** How many tags a record of this type can have; 0 for as many as people like. */
    public function most(TypeDefinition $type): int
    {
        return max(0, (int) $type->params->get('tags_max', 25));
    }

    /**
     * Tags to choose from. A tag that is only on records this person cannot see is not offered: its name could
     * tell what they are about.
     *
     * @return Tag[] The most used first
     */
    public function offer(AppDefinition $app, User $user, string $like = '', int $limit = 20): array
    {
        return $this->finder->tags($app, $user, like: $like, limit: $limit, withUnused: true);
    }

    /**
     * Turns what was typed into tags. New ones are made later, in the transaction that saves the record.
     *
     * @param Tag[] $had The tags the record has now
     *
     * @return array<string, Tag|string> Word => the tag, or the title of a new one
     */
    public function check(AppDefinition $app, TypeDefinition $type, mixed $input, array $had, User $user): array
    {
        $titles = TagStore::titles($input);
        $known  = $this->store->find($titles);
        $chosen = [];

        foreach ($titles as $word => $title) {
            $chosen[$word] = $known[$word] ?? $title;
        }

        if (!$this->mayMake($app, $type, $user)) {
            $ids     = array_map(static fn (Tag $tag) => $tag->id, [...$had, ...$known]);
            $offered = $ids === [] ? [] : $this->finder->tags($app, $user, $ids, withUnused: true);
            $wrong   = array_filter($chosen, static fn (Tag|string $tag) => \is_string($tag)
                || !\in_array($tag->id, array_map(static fn (Tag $item) => $item->id, [...$had, ...$offered]), true));

            if ($wrong !== []) {
                // The same words for a tag they may not know about as for one that does not exist.
                throw new InvalidRecord(['tags' => Text::sprintf('COM_JOOMCCK_ERROR_TAGS_NEW', implode(', ', array_intersect_key($titles, $wrong)))]);
            }
        }

        $this->demandRoom($type, \count($chosen), \count($had));

        return $chosen;
    }

    /** A record that has too many already keeps them, but gets no more. */
    public function demandRoom(TypeDefinition $type, int $wanted, int $has): void
    {
        $most = $this->most($type);

        if ($most > 0 && $wanted > max($most, $has)) {
            throw new InvalidRecord(['tags' => Text::plural('COM_JOOMCCK_ERROR_TAGS_MAX', $most)]);
        }
    }

    /**
     * @param array<string, Tag|string> $chosen
     *
     * @return int[]
     */
    public function ids(array $chosen, User $user): array
    {
        return array_values(array_map(
            fn (Tag|string $tag) => \is_string($tag) ? $this->store->make($tag, (int) $user->id) : $tag->id,
            $chosen
        ));
    }
}
