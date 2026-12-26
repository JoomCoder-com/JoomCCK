<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Files;

\defined('_JEXEC') or die;

/** A size a field shows its pictures in. The field's owner sets it; a visitor can only ask for its name. */
final class PictureSize
{
    /** Even "as uploaded" is not larger than this on a page. */
    public const MOST = 2560;

    public readonly int $width;

    public readonly int $height;

    /**
     * @param int  $width  0 = as wide as the height allows
     * @param int  $height 0 = as high as the width allows
     * @param bool $crop   Fill the box and cut off the rest, instead of showing the whole picture
     */
    public function __construct(
        public readonly string $name,
        int $width,
        int $height,
        public readonly bool $crop = false,
        public readonly int $quality = 82
    ) {
        $this->width  = min(self::MOST, max(0, $width ?: ($height ? 0 : self::MOST)));
        $this->height = min(self::MOST, max(0, $height ?: ($width ? 0 : self::MOST)));
    }

    /** @return array{int, int} Width and height for a picture of this size. It is never made larger than it is. */
    public function of(int $width, int $height, int $scale = 1): array
    {
        $width  = max(1, $width);
        $height = max(1, $height);
        $wide   = $this->width * $scale;
        $high   = $this->height * $scale;

        if ($this->crop && $wide > 0 && $high > 0) {
            $factor = min(1, $width / $wide, $height / $high);

            return [max(1, (int) round($wide * $factor)), max(1, (int) round($high * $factor))];
        }

        $factor = min(1, $wide > 0 ? $wide / $width : 1, $high > 0 ? $high / $height : 1);

        return [max(1, (int) round($width * $factor)), max(1, (int) round($height * $factor))];
    }

    /** Is the original large enough for a sharper copy for screens with double the pixels? */
    public function hasDouble(int $width, int $height): bool
    {
        return $this->of($width, $height, 2)[0] >= $this->of($width, $height)[0] * 1.3;
    }

    /** The file name of a copy. New settings make a new name, so nobody sees an old copy. */
    public function file(int $scale, string $ext): string
    {
        $rules = implode('.', [$this->width, $this->height, (int) $this->crop, $this->quality]);

        return $this->name . '-' . substr(md5($rules), 0, 8) . ($scale > 1 ? '-' . $scale : '') . '.' . $ext;
    }
}
