<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Record;

use JoomCoder\Component\Joomcck\Administrator\Structure\TypeDefinition;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** The comment settings of a content type. Their names start with "comments_" in its settings. */
final class CommentRules
{
    /** What counts until somebody saves the settings. */
    public const DEFAULTS = [
        'by'                   => 'none',
        'access'               => 1,
        'write_access'         => 2,
        'approve'              => 'guests',
        'edit_own'             => 1,
        'delete_own'           => 1,
        'author_moderates'     => 0,
        'author_closes'        => 1,
        'level_access'         => 0,
        'private_write_access' => 0,
        'private_access'       => 0,
        'private_author'       => 1,
        'vote_access'          => 0,
        'votes_access'         => 1,
        'unpublish_at'         => 0,
        'title'                => '',
        'show'                 => ['title', 'name', 'date', 'avatar'],
        'sort'                 => 'oldest',
        'limit'                => 20,
        'limit_choice'         => 0,
        'depth'                => 5,
        'fold'                 => 0,
        'editor'               => 0,
        'height'               => 120,
        'language'             => 'all',
        'feed'                 => 0,
    ];

    private function __construct(private readonly ?Registry $settings)
    {
    }

    public static function of(?TypeDefinition $type): self
    {
        return new self($type?->params);
    }

    public function get(string $name): mixed
    {
        return $this->settings?->get('comments_' . $name) ?? self::DEFAULTS[$name];
    }

    public function int(string $name): int
    {
        return (int) $this->get($name);
    }

    /** Do people write with an editor? */
    public function isRich(): bool
    {
        return $this->int('editor') === 1;
    }

    /** Does this type have the comments of JoomCCK? */
    public function areOn(): bool
    {
        return $this->get('by') === 'comments';
    }

    /** @param string $part "title", "name", "date" or "avatar" */
    public function shows(string $part): bool
    {
        return \in_array($part, (array) $this->get('show'), true);
    }
}
