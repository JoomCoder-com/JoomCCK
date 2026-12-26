<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Structure;

use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** One category of an App. Its text is not in here: StructureRepository::categoryTexts() reads it when it is shown. */
final class Category
{
    private ?Registry $settings = null;

    public function __construct(
        public readonly int $id,
        public readonly int $appId,
        /** 0 for a category at the top */
        public readonly int $parentId,
        public readonly string $title,
        public readonly string $alias,
        public readonly int $state,
        public readonly int $access,
        public readonly string $language,
        public readonly string $image,
        private readonly string $params = ''
    ) {
    }

    /** A setting of this category; '' means that the setting of the App counts. */
    public function setting(string $name, mixed $default = ''): mixed
    {
        // An App can have thousands of categories, and most of them are never asked.
        $this->settings ??= new Registry($this->params);

        return $this->settings->get($name, $default);
    }

    /** @return array<string, mixed> */
    public function settings(): array
    {
        return (new Registry($this->params))->toArray();
    }
}
