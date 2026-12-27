<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Joomcck\Video\Extension;

use JoomCoder\Component\Joomcck\Administrator\Fields\FileField;
use JoomCoder\Component\Joomcck\Administrator\Fields\ReadsVersion6;
use JoomCoder\Component\Joomcck\Administrator\Files\FileTypes;
use JoomCoder\Component\Joomcck\Administrator\Form\Block;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use JoomCoder\Plugin\Joomcck\Video\VideoLinks;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** Uploaded videos and links to videos, in one list. A link is stored as {"url": "...", "site": "vimeo", "key": "1"}. */
final class Video extends FileField implements ReadsVersion6
{
    public function icon(): string
    {
        return 'video';
    }

    public function kind(): string
    {
        return FileTypes::VIDEO;
    }

    protected function usualEndings(): string
    {
        return 'mp4, webm, mov';
    }

    public function plays(): bool
    {
        return true;
    }

    public function takesLinks(FieldDefinition $field): bool
    {
        return $this->mostLinks($field) > 0;
    }

    public function isMultiple(FieldDefinition $field): bool
    {
        return $this->most($field) + $this->mostLinks($field) > 1;
    }

    public function accessTo(string $what, FieldDefinition $field): int
    {
        return (int) $field->params->get($what === 'link' ? 'link_access' : 'upload_access', 1);
    }

    protected function usualSize(): int
    {
        return 500;
    }

    protected function usualDownload(): int
    {
        return 0;
    }

    public function settings(): array
    {
        return [
            Block::box(Text::_('COM_JOOMCCK_TAB_SETTINGS'), ...[
                ...array_values($this->uploadSettings()),
                Input::level('upload_access', 0)->label(Text::_('PLG_JOOMCCK_VIDEO_UPLOAD_ACCESS'))->default(1),
                Input::level('link_access', 0)->label(Text::_('PLG_JOOMCCK_VIDEO_LINK_ACCESS'))->help(Text::_('PLG_JOOMCCK_VIDEO_LINK_ACCESS_DESC'))->default(1),
                Input::number('max_links')->label(Text::_('PLG_JOOMCCK_VIDEO_MAX_LINKS'))->min(0)->max(50)->default(5),
                Input::choice('sites')->multiple()->label(Text::_('PLG_JOOMCCK_VIDEO_SITES'))->options([
                    'youtube'     => 'YouTube',
                    'vimeo'       => 'Vimeo',
                    'dailymotion' => 'Dailymotion',
                    'file'        => Text::_('PLG_JOOMCCK_VIDEO_FILE_LINK'),
                ])->default(['youtube', 'vimeo']),
                Input::textarea('hosts', 2)->label(Text::_('PLG_JOOMCCK_VIDEO_HOSTS'))->help(Text::_('PLG_JOOMCCK_VIDEO_HOSTS_DESC'))->max(2000),
                ...$this->listSettings(),
            ]),
            Block::box(
                Text::_('COM_JOOMCCK_TAB_LOOK'),
                Input::menu('start')->label(Text::_('PLG_JOOMCCK_VIDEO_START'))->help(Text::_('PLG_JOOMCCK_VIDEO_START_DESC'))->required()
                    ->options(['click' => Text::_('PLG_JOOMCCK_VIDEO_START_CLICK'), 'page' => Text::_('PLG_JOOMCCK_VIDEO_START_PAGE')])->default('click'),
                $this->downloadsSetting()
            ),
        ];
    }

    protected function link(array $row, FieldDefinition $field): ?array
    {
        $text = \is_scalar($row['url'] ?? null) ? trim((string) $row['url']) : '';

        // What can't be read stays, without a site, so the person sees it again next to the message.
        return $text === '' ? null : ($this->links($field)->read($text) ?? ['url' => mb_substr($text, 0, 4000)]);
    }

    public function validate(array $values, FieldDefinition $field): ?string
    {
        $rows  = array_map($this->unpack(...), $values);
        $links = array_filter($rows, static fn (array $row) => isset($row['url']));

        foreach ($links as $row) {
            if (!isset($row['site'])) {
                return Text::sprintf('PLG_JOOMCCK_VIDEO_LINK_WRONG', mb_substr($row['url'], 0, 60), $this->siteNames($field));
            }
        }

        if (\count($links) > $this->mostLinks($field)) {
            return Text::plural('PLG_JOOMCCK_VIDEO_N_LINKS', $this->mostLinks($field));
        }

        return parent::validate(array_values(array_filter($values, fn (string $value) => !isset($this->unpack($value)['url']))), $field);
    }

    public function plainText(string $value): string
    {
        return trim(parent::plainText($value) . ' ' . ($this->unpack($value)['url'] ?? ''));
    }

    public function links(FieldDefinition $field): VideoLinks
    {
        return new VideoLinks((array) $field->params->get('sites', ['youtube', 'vimeo']), VideoLinks::hosts((string) $field->params->get('hosts', '')));
    }

    private function mostLinks(FieldDefinition $field): int
    {
        return min(50, max(0, (int) $field->params->get('max_links', 5)));
    }

    private function siteNames(FieldDefinition $field): string
    {
        $names = array_intersect_key(VideoLinks::SITES, array_flip((array) $field->params->get('sites', ['youtube', 'vimeo'])));

        return implode(', ', [...array_values($names), ...VideoLinks::hosts((string) $field->params->get('hosts', ''))]) ?: '-';
    }

    public function version6Types(): array
    {
        return ['video'];
    }

    public function version6Field(string $type, Registry $old): ?array
    {
        $isOne = (int) $old->get('only_one', 0) === 1;
        $most  = [(int) $old->get('embed_max_count', 0), (int) $old->get('link_max_count', 0)];

        return ['params' => [
            'max'           => $isOne ? 1 : max(0, (int) $old->get('max_count', 0)),
            'upload_access' => max(0, (int) $old->get('upload', 1)),
            'link_access'   => max(0, (int) $old->get('link', 1)),
            // 0 was "as many as you like".
            'max_links'     => $isOne ? 1 : (\in_array(0, $most, true) ? 50 : min(50, array_sum($most))),
            'sites'         => ['youtube', 'vimeo', 'dailymotion', 'file'],
        ] + $this->version6Upload($old)];
    }

    /** {"files": [...], "link": ["https://..."], "embed": ["<iframe ...>"]} */
    public function version6Values(mixed $stored, Registry $old): array
    {
        $stored = \is_object($stored) ? (array) $stored : $stored;
        $values = \is_array($stored) && (isset($stored['files']) || array_is_list($stored)) ? $this->version6Files($stored) : [];

        foreach (['link', 'embed'] as $kind) {
            foreach (\is_array($stored) ? (array) ($stored[$kind] ?? []) : [] as $text) {
                if (!\is_scalar($text) || trim((string) $text) === '') {
                    continue;
                }

                $text  = trim((string) $text);
                $sites = ['youtube', 'vimeo', 'dailymotion', 'file'];
                $row   = (new VideoLinks($sites, []))->read($text);

                // A player of another website: accept() below adds that website to the settings.
                if ($row === null && preg_match('#(?:https?:)?//([a-z0-9.-]+)#i', $text, $host)) {
                    $row = (new VideoLinks($sites, VideoLinks::hosts($host[1])))->read($text);
                }

                $values[] = $row ? $this->pack($row) : null;
            }
        }

        return $values;
    }

    public function accept(Registry $settings, array $records): void
    {
        $isFile = fn (string $value) => !isset($this->unpack($value)['url']);

        parent::accept($settings, array_map(static fn (array $values) => array_filter($values, $isFile), $records));

        $hosts = VideoLinks::hosts((string) $settings->get('hosts', ''));
        $most  = (int) $settings->get('max_links', 5);

        foreach ($records as $values) {
            $links = array_filter($values, static fn (string $value) => !$isFile($value));
            $most  = max($most, \count($links));

            foreach ($links as $value) {
                $row = $this->unpack($value);

                if (($row['site'] ?? '') === 'other') {
                    $hosts[] = strtolower((string) parse_url($row['url'], PHP_URL_HOST));
                }
            }
        }

        $settings->set('max_links', min(50, $most));
        $settings->set('hosts', implode("\n", array_unique($hosts)));
    }
}
