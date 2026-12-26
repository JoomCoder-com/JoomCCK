<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Joomcck\Video;

\defined('_JEXEC') or die;

/**
 * Reads the address of a video, or the code to embed it, and keeps only which site and which video it is. The
 * player is made from that: nothing a person pasted is ever printed as HTML.
 */
final class VideoLinks
{
    public const SITES = ['youtube' => 'YouTube', 'vimeo' => 'Vimeo', 'dailymotion' => 'Dailymotion'];

    /**
     * @param string[] $sites The sites the owner of the field allows; "file" for a link to a video file
     * @param string[] $hosts Other websites whose players are allowed
     */
    public function __construct(private readonly array $sites, private readonly array $hosts)
    {
    }

    /** One host a line, as people write them. @return string[] */
    public static function hosts(string $setting): array
    {
        $hosts = array_map(
            static fn (string $line) => strtolower(preg_replace('#^(https?:)?//|[/:].*$#i', '', trim($line))),
            preg_split('/[\s,]+/', $setting, -1, PREG_SPLIT_NO_EMPTY)
        );

        return array_values(array_unique(array_filter($hosts, static fn (string $host) => preg_match('/^([a-z0-9-]+\.)+[a-z0-9-]{2,}$/', $host) === 1)));
    }

    /** @return array{url: string, site: string, key?: string}|null */
    public function read(string $text): ?array
    {
        $url = $this->address($text);

        if ($url === null) {
            return null;
        }

        foreach (array_keys(self::SITES) as $site) {
            if (\in_array($site, $this->sites, true) && ($key = self::key($site, $url)) !== null) {
                return ['url' => self::page($site, $key), 'site' => $site, 'key' => $key];
            }
        }

        if (\in_array('file', $this->sites, true) && preg_match('/\.(mp4|m4v|webm|ogv|mov)$/i', (string) parse_url($url, PHP_URL_PATH))) {
            return ['url' => $url, 'site' => 'file'];
        }

        return \in_array(strtolower((string) parse_url($url, PHP_URL_HOST)), $this->hosts, true) ? ['url' => $url, 'site' => 'other'] : null;
    }

    /**
     * How to show a stored link now: the settings can be stricter than on the day it was saved.
     *
     * @return array{name: string, page: string, player: string, file: string} "player" is for an iframe, "file" for a video tag
     */
    public function show(array $row): array
    {
        $url  = (string) ($row['url'] ?? '');
        $url  = preg_match('#^https?://[^\s<>"\'\\\\]+$#i', $url) ? $url : '';
        $site = (string) ($row['site'] ?? '');
        $key  = (string) ($row['key'] ?? '');
        $name = self::SITES[$site] ?? (string) parse_url($url, PHP_URL_HOST);

        // The key is read again from the address it makes, so a changed row can't lead anywhere else.
        if (isset(self::SITES[$site]) && self::key($site, self::page($site, $key)) !== $key) {
            return ['name' => $name, 'page' => '', 'player' => '', 'file' => ''];
        }

        $isOpen = \in_array($site, $this->sites, true);

        return [
            'name'   => $name,
            'page'   => $url,
            'player' => match (true) {
                $site === 'youtube' && $isOpen     => 'https://www.youtube-nocookie.com/embed/' . $key,
                $site === 'vimeo' && $isOpen       => 'https://player.vimeo.com/video/' . strtr($key, ['/' => '?h=']) . (str_contains($key, '/') ? '&' : '?') . 'dnt=1',
                $site === 'dailymotion' && $isOpen => 'https://geo.dailymotion.com/player.html?video=' . $key,
                $site === 'other' && \in_array(strtolower((string) parse_url($url, PHP_URL_HOST)), $this->hosts, true) => $url,
                default                            => '',
            },
            'file'   => $site === 'file' && $isOpen ? $url : '',
        ];
    }

    /** The https address in a link or in a piece of HTML; null when there is none. */
    private function address(string $text): ?string
    {
        $text = trim($text);

        if (str_contains($text, '<')) {
            $text = preg_match('/<(?:iframe|embed|video|source)\b[^>]*?\ssrc\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', $text, $found)
                ? html_entity_decode(trim($found[1] . ($found[2] ?? '') . ($found[3] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
        }

        if (str_starts_with($text, '//')) {
            $text = 'https:' . $text;
        } elseif (preg_match('#^[\w-]+(\.[\w-]+)+/#', $text)) {
            $text = 'https://' . $text;
        }

        // A page with https can't show a player without it.
        $text = preg_replace('#^http://#i', 'https://', $text);

        return preg_match('#^https://[^\s<>"\'\\\\@]+$#i', $text) && filter_var($text, FILTER_VALIDATE_URL) && mb_strlen($text) <= 1000 ? $text : null;
    }

    private static function key(string $site, string $url): ?string
    {
        $pattern = match ($site) {
            'youtube'     => '#^https://(?:(?:www\.|m\.|music\.)?youtube(?:-nocookie)?\.com/(?:watch\?(?:[^\#]*&)?v=|embed/|shorts/|live/|v/)|youtu\.be/)([\w-]{11})(?:[?&/\#]|$)#i',
            'vimeo'       => '#^https://(?:www\.)?(?:player\.)?vimeo\.com/(?:video/|channels/[\w-]+/|groups/[\w-]+/videos/)?(\d{4,12})(?:/([0-9a-f]{6,20})|\?(?:[^\#]*&)?h=([0-9a-f]{6,20}))?(?:[?&/\#]|$)#i',
            'dailymotion' => '#^https://(?:(?:www\.)?dailymotion\.com/(?:embed/)?video/|dai\.ly/|geo\.dailymotion\.com/player(?:/\w+)?\.html\?(?:[^\#]*&)?video=)(\w{5,12})(?:[?&/_\#]|$)#i',
            default       => '',
        };

        if ($pattern === '' || !preg_match($pattern, $url, $found)) {
            return null;
        }

        $secret = ($found[2] ?? '') . ($found[3] ?? '');

        return $found[1] . ($secret !== '' ? '/' . $secret : '');
    }

    private static function page(string $site, string $key): string
    {
        return match ($site) {
            'youtube'     => 'https://www.youtube.com/watch?v=' . $key,
            'vimeo'       => 'https://vimeo.com/' . $key,
            'dailymotion' => 'https://www.dailymotion.com/video/' . $key,
            default       => '',
        };
    }
}
