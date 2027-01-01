<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Extension;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Application\WebApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Language;
use Joomla\CMS\Language\LanguageFactoryInterface;

\defined('_JEXEC') or die;

/** Does some work in another language: a mail is for somebody else than who opened the page that sends it. */
final class OtherLanguage
{
    /** @var array<string, Language> */
    private array $languages = [];

    public function __construct(private readonly LanguageFactoryInterface $factory)
    {
    }

    /**
     * @template T
     *
     * @param callable(): T $work
     *
     * @return T
     */
    public function in(string $tag, callable $work): mixed
    {
        $cms    = Factory::getApplication();
        $before = $cms->getLanguage();

        if ($before->getTag() === $tag) {
            return $work();
        }

        if (!isset($this->languages[$tag])) {
            $this->languages[$tag] = $this->factory->createLanguage($tag, (bool) $cms->get('debug_lang'));
            $cms->bootComponent('com_joomcck')->loadTexts($this->languages[$tag]);
        }

        try {
            self::speak($cms, $this->languages[$tag]);

            return $work();
        } finally {
            self::speak($cms, $before);
        }
    }

    /** Joomla has two places for the language of now, and the command line has no method to change its own. */
    private static function speak(CMSApplicationInterface $cms, Language $language): void
    {
        Factory::$language = $language;

        if ($cms instanceof WebApplication) {
            $cms->loadLanguage($language);

            return;
        }

        \Closure::bind(function () use ($language): void {
            $this->language = $language;
        }, $cms, $cms::class)();
    }
}
