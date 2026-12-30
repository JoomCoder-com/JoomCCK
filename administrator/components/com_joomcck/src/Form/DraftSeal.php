<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Form;

use Joomla\CMS\Application\CMSApplicationInterface;

\defined('_JEXEC') or die;

/**
 * A form or a set of filters somebody is still building, on its way from the management app to the page of the website
 * that shows it. The website only draws what the server sealed a moment ago, and only for the person who builds it.
 */
final class DraftSeal
{
    private const MINUTES = 10;

    public function __construct(private readonly CMSApplicationInterface $cms)
    {
    }

    /** @param array<string, mixed> $draft */
    public function seal(array $draft, int $userId): string
    {
        $text = base64_encode(json_encode(['by' => $userId, 'until' => time() + 60 * self::MINUTES, 'draft' => $draft], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $text . '.' . $this->sign($text);
    }

    /** @return array{by: int, draft: array}|null Null when the seal is broken or too old */
    public function open(string $sealed): ?array
    {
        [$text, $sign] = explode('.', $sealed, 2) + ['', ''];

        if ($text === '' || !hash_equals($this->sign($text), $sign)) {
            return null;
        }

        $content = json_decode((string) base64_decode($text, true), true);

        return \is_array($content) && ($content['until'] ?? 0) >= time() ? ['by' => (int) $content['by'], 'draft' => (array) $content['draft']] : null;
    }

    private function sign(string $text): string
    {
        return hash_hmac('sha256', 'joomcck-draft:' . $text, (string) $this->cms->get('secret'));
    }
}
