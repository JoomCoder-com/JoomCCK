<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Form;

use Joomla\Event\Event;

\defined('_JEXEC') or die;

/** Asks plugins of the groups "joomcck" and "joomcckapps" for own blocks of forms. */
final class RegisterBlocksEvent extends Event
{
    public const NAME = 'onJoomcckRegisterBlocks';

    /** @var array<string, BlockKind> */
    private array $kinds = [];

    public function __construct()
    {
        parent::__construct(self::NAME);
    }

    public function add(BlockKind $kind): void
    {
        $this->kinds[$kind->name] ??= $kind;
    }

    /** @return array<string, BlockKind> */
    public function kinds(): array
    {
        return $this->kinds;
    }
}
