<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Packages;

use JoomCoder\Component\Joomcck\Administrator\Fields\FieldType;
use JoomCoder\Component\Joomcck\Administrator\Fields\RegisterFieldsEvent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;

\defined('_JEXEC') or die;

/**
 * An App package: one plugin of the "joomcckapps" group with everything an App needs.
 *
 *  app.json              its content types, fields and settings
 *  layouts/              its own layouts; a site template can still override each of them
 *  src/Field/Hours.php   its own field types, here "<package>_hours", usable in every App
 *  forms/fields/hours.xml, layouts/fields/<package>_hours/   the settings and layouts of that field
 *
 * A package that also reacts to events extends this class; see docs/apps.md.
 */
class AppPackage extends CMSPlugin implements SubscriberInterface
{
    protected $autoloadLanguage = true;

    private string $namespace = '';

    public static function getSubscribedEvents(): array
    {
        return [
            RegisterPackagesEvent::NAME => 'onRegisterPackage',
            RegisterFieldsEvent::NAME   => 'onRegisterFields',
        ];
    }

    /** The namespace of the plugin's manifest; its field classes are looked for below it. */
    final public function setNamespace(string $namespace): void
    {
        $this->namespace = $namespace;
    }

    final public function name(): string
    {
        return $this->_name;
    }

    public function title(): string
    {
        return Text::_('PLG_JOOMCCKAPPS_' . strtoupper($this->name()) . '_TITLE');
    }

    public function description(): string
    {
        return Text::_('PLG_JOOMCCKAPPS_' . strtoupper($this->name()) . '_XML_DESCRIPTION');
    }

    /** A Font Awesome icon name. */
    public function icon(): string
    {
        return 'cube';
    }

    /** What app.json says, read when someone makes an App of this package. */
    public function blueprint(): array
    {
        return json_decode((string) file_get_contents($this->folder() . '/app.json'), true, 32, JSON_THROW_ON_ERROR);
    }

    final public function layoutFolder(): string
    {
        return $this->folder() . '/layouts';
    }

    final public function onRegisterPackage(RegisterPackagesEvent $event): void
    {
        $event->add($this);
    }

    final public function onRegisterFields(RegisterFieldsEvent $event): void
    {
        foreach (glob($this->folder() . '/src/Field/*.php') ?: [] as $file) {
            $class = $this->namespace . '\\Field\\' . basename($file, '.php');
            $name  = strtolower(basename($file, '.php'));

            if (is_subclass_of($class, FieldType::class)) {
                $event->add(new $class(
                    $this->name() . '_' . $name,
                    $this->folder() . '/forms/fields/' . $name . '.xml',
                    $this->layoutFolder()
                ));
            }
        }
    }

    private function folder(): string
    {
        return JPATH_PLUGINS . '/joomcckapps/' . $this->name();
    }
}
