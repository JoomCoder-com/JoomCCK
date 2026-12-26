<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Helper;

\defined('_JEXEC') or die;

/** One file of a record, as a layout needs it. All texts are plain: escape them. */
final class FileView
{
    public function __construct(
        /** 0 for a link or a picture of the media manager */
        public readonly int $id,
        public readonly string $name,
        /** What people wrote about it; both can be empty */
        public readonly string $title,
        public readonly string $text,
        public readonly string $ext,
        /** For people, such as "2.4 MB" */
        public readonly string $size,
        public readonly int $width,
        public readonly int $height,
        /** To look at it or play it in the browser; '' when this person may not, or no browser can */
        public readonly string $url,
        /** To save it; '' when this person may not */
        public readonly string $saveUrl,
        /** @var array<string, string> For sound: artist, album, year, comment, genre */
        public readonly array $tags,
        /** @var array<string, mixed> Everything that is stored about it */
        public readonly array $data,
        /** @internal */
        public readonly string $key = '',
        /** @internal */
        public readonly string $copyEnding = '',
        /** @internal */
        public readonly string $copyUrl = '',
        /** @internal */
        public readonly bool $public = false,
        /** @internal @var array<string, \JoomCoder\Component\Joomcck\Administrator\Files\PictureSize> */
        public readonly array $sizes = []
    ) {
    }

    /** The title, or without one the name of the file. */
    public function label(): string
    {
        return $this->title !== '' ? $this->title : $this->name;
    }
}
