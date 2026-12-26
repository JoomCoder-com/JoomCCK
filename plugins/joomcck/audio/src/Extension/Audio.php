<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Joomcck\Audio\Extension;

use JoomCoder\Component\Joomcck\Administrator\Fields\FileField;
use JoomCoder\Component\Joomcck\Administrator\Fields\ReadsVersion6;
use JoomCoder\Component\Joomcck\Administrator\Files\FileTypes;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

final class Audio extends FileField implements ReadsVersion6
{
    public function icon(): string
    {
        return 'music';
    }

    public function kind(): string
    {
        return FileTypes::AUDIO;
    }

    protected function usualEndings(): string
    {
        return 'mp3, m4a, ogg, wav';
    }

    public function plays(): bool
    {
        return true;
    }

    public function version6Types(): array
    {
        return ['audio'];
    }

    public function version6Field(string $type, Registry $old): ?array
    {
        // The rest of the look was in the settings of the old template, which is not one of ours.
        return ['params' => $this->version6Upload($old) + ['style' => 'player']];
    }

    public function version6Values(mixed $stored, Registry $old): array
    {
        return $this->version6Files($stored);
    }
}
