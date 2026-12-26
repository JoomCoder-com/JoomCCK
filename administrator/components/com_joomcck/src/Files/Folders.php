<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Files;

use Joomla\Filesystem\Exception\FilesystemException;
use Joomla\Filesystem\Folder;

\defined('_JEXEC') or die;

/** Joomla's folder functions stop with an error when somebody else does the same at the same moment. These do not. */
final class Folders
{
    /** @return bool Is the folder there now? */
    public static function create(string $folder): bool
    {
        // One try for each folder of the path that another request can make first.
        for ($try = 0; $try < 10 && !is_dir($folder); $try++) {
            try {
                Folder::create($folder);
            } catch (FilesystemException) {
                usleep(1000);
            }
        }

        return is_dir($folder);
    }

    /** What has to go is gone after this, or there is an error. */
    public static function delete(string $folder): void
    {
        for ($try = 1; is_dir($folder); $try++) {
            try {
                Folder::delete($folder);
            } catch (\Throwable $error) {
                if ($try === 3) {
                    throw $error;
                }

                usleep(20000);
            }

            clearstatcache();
        }
    }
}
