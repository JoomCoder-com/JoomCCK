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
use JoomCoder\Component\Joomcck\Administrator\Form\Block;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use Joomla\CMS\Language\Text;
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

    public function settings(): array
    {
        $tags = [];

        foreach (['artist', 'album', 'year', 'genre', 'comment'] as $tag) {
            $tags[$tag] = Text::_('PLG_JOOMCCK_AUDIO_' . strtoupper($tag));
        }

        return [
            Block::box(Text::_('COM_JOOMCCK_TAB_SETTINGS'), ...array_values(parent::settings())),
            Block::box(
                Text::_('COM_JOOMCCK_TAB_LOOK'),
                Input::menu('style')->label(Text::_('PLG_JOOMCCK_AUDIO_STYLE'))->required()
                    ->options(['each' => Text::_('PLG_JOOMCCK_AUDIO_EACH'), 'player' => Text::_('PLG_JOOMCCK_AUDIO_PLAYER')])->default('each'),
                Input::choice('tags')->multiple()->label(Text::_('PLG_JOOMCCK_AUDIO_TAGS'))->help(Text::_('PLG_JOOMCCK_AUDIO_TAGS_DESC'))->options($tags),
                $this->downloadsSetting()
            ),
        ];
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
