<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Fields;

use JoomCoder\Component\Joomcck\Administrator\Extension\PluginTexts;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;

\defined('_JEXEC') or die;

/** The plugin around a field type. Field authors never touch it: they write one FieldType class. */
final class FieldPlugin extends CMSPlugin implements SubscriberInterface
{
    use PluginTexts;

    protected $autoloadLanguage = true;

    private ?FieldType $field = null;

    public static function getSubscribedEvents(): array
    {
        return [RegisterFieldsEvent::NAME => 'register'];
    }

    public function setField(FieldType $field): void
    {
        $this->field = $field;
    }

    public function register(RegisterFieldsEvent $event): void
    {
        if ($this->field !== null) {
            $event->add($this->field);
        }
    }
}
