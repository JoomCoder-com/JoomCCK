<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Fields;

use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Event\DispatcherInterface;

\defined('_JEXEC') or die;

/** The field types installed on this site: enabled plugins of the "joomcck" group, and the fields inside App packages. */
final class FieldRegistry
{
    /** @var array<string, FieldType>|null */
    private ?array $fields = null;

    public function __construct(private readonly DispatcherInterface $dispatcher)
    {
    }

    /** @return array<string, FieldType> */
    public function all(): array
    {
        if ($this->fields === null) {
            PluginHelper::importPlugin('joomcck', null, true, $this->dispatcher);
            PluginHelper::importPlugin('joomcckapps', null, true, $this->dispatcher);

            $event = new RegisterFieldsEvent();
            $this->dispatcher->dispatch(RegisterFieldsEvent::NAME, $event);

            $this->fields = $event->fields();
            ksort($this->fields);
        }

        return $this->fields;
    }

    /** Null when its plugin is missing or off: the values stay stored, the field is just not shown. */
    public function get(string $type): ?FieldType
    {
        return $this->all()[$type] ?? null;
    }
}
