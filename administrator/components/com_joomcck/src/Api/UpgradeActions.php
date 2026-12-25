<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Api;

use JoomCoder\Component\Joomcck\Administrator\Migration\Migrator;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/** The upgrade from JoomCCK 6, for the "Upgrade" page. */
final class UpgradeActions extends Actions
{
    /** Short enough for every web server; the page asks again until it is done. */
    private const SECONDS = 4.0;

    public function status(array $input, User $user): array
    {
        $migrator = $this->migrator();
        $state    = $migrator->state();

        return [
            'state'     => $state,
            'conflicts' => $state === 'blocked' ? $migrator->conflicts() : [],
            'preview'   => $state === 'ready' ? $migrator->preview() : null,
            'steps'     => array_values(array_map(static fn (object $step) => [
                'name'     => $step->step,
                'done'     => (int) $step->done,
                'total'    => (int) $step->total,
                'finished' => $step->finished !== null,
            ], $migrator->progress())),
            'notes'     => $state === 'done' ? $migrator->notes() : [],
            'waiting'   => $state === 'done' ? $migrator->waiting() : [],
        ];
    }

    public function run(array $input, User $user): array
    {
        $this->migrator()->run(self::SECONDS);

        return $this->status($input, $user);
    }

    public function undo(array $input, User $user): array
    {
        $this->migrator()->undo();

        return $this->status($input, $user);
    }

    public function convert(array $input, User $user): array
    {
        $this->migrator()->convert((int) ($input['id'] ?? 0));

        return $this->status($input, $user);
    }

    private function migrator(): Migrator
    {
        return $this->container->get(Migrator::class);
    }
}
