<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Console\Joomcck;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\Installer;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** Writes new plugins from the files in stubs/. It never changes or replaces a file that exists. */
final class Scaffold
{
    public function __construct(public readonly string $name, private readonly string $vendor)
    {
        if (!preg_match('/^[a-z][a-z0-9_]{1,40}$/', $name)) {
            throw new \InvalidArgumentException('The name has to be 2 to 41 lower case letters, digits or "_", and start with a letter.');
        }

        if (!preg_match('/^[A-Z][A-Za-z0-9]*$/', $vendor)) {
            throw new \InvalidArgumentException('The vendor has to be a PHP namespace such as Acme.');
        }
    }

    /** @return array<string, string> Path in the plugin => content */
    public function app(bool $withExamples = true): array
    {
        $files = $this->stubs('app');

        return $withExamples ? $files : array_filter(
            $files,
            static fn (string $path) => !preg_match('#^(layouts|forms|src/Field)/#', $path),
            ARRAY_FILTER_USE_KEY
        );
    }

    /** @return array<string, string> */
    public function field(): array
    {
        return $this->stubs('field');
    }

    /** @param array<string, string> $files */
    public function write(string $group, array $files): string
    {
        $folder = 'plugins/' . $group . '/' . $this->name;

        if (file_exists(JPATH_ROOT . '/' . $folder)) {
            throw new \RuntimeException($folder . ' exists already.');
        }

        // The manifest names these folders, so they are there even when they start empty.
        foreach (['forms', 'layouts', 'language', 'services', 'src'] as $name) {
            $files[$name . '/index.html'] ??= '<!DOCTYPE html><title></title>' . "\n";
        }

        foreach ($files as $path => $content) {
            $this->put($folder . '/' . $path, $content);
        }

        return $folder;
    }

    /** Adds this field to an App package that exists. */
    public function addFieldTo(string $app): string
    {
        $folder = 'plugins/joomcckapps/' . $app;

        if (!preg_match('/^[a-z][a-z0-9_]*$/', $app) || !is_file(JPATH_ROOT . '/' . $folder . '/' . $app . '.xml')) {
            throw new \RuntimeException('There is no App package ' . $app . '. Make it with joomcck:make:app.');
        }

        $namespace = (string) simplexml_load_file(JPATH_ROOT . '/' . $folder . '/' . $app . '.xml')->namespace;
        $type      = $app . '_' . $this->fileName();
        $script    = 'fields/' . $this->fileName() . '.js';
        $media     = 'plg_joomcckapps_' . $app;
        $replace   = ['{{namespace}}' => $namespace . '\\Field', '{{NAME}}' => strtoupper($type), '{{type}}' => $type, '{{script}}' => $media . '/' . $script];
        $stubs     = $this->stubs('field', $replace);
        $files     = [
            'src/Field/' . $this->className() . '.php'       => $stubs['src/Extension/' . $this->className() . '.php'],
            'forms/fields/' . $this->fileName() . '.xml'     => $stubs['forms/settings.xml'],
            'layouts/fields/' . $type . '/output.php'        => $stubs['layouts/fields/' . $type . '/output.php'],
            'media/' . $script                               => $stubs['media/input.js'],
        ];

        foreach (array_keys($files) as $path) {
            if (file_exists(JPATH_ROOT . '/' . $folder . '/' . $path)) {
                throw new \RuntimeException($folder . '/' . $path . ' exists already.');
            }
        }

        foreach ($files as $path => $content) {
            $this->put($folder . '/' . $path, $content);
        }

        $this->publish($media, $folder . '/media');

        $language = JPATH_ROOT . '/' . $folder . '/language/en-GB/plg_joomcckapps_' . $app . '.ini';
        file_put_contents($language, $stubs['language/en-GB/plg_joomcck_' . $this->name . '.ini'], FILE_APPEND);

        return $folder;
    }

    /** Tells Joomla about the new plugin and switches it on, the same as Discover in the Extensions manager. */
    public function install(string $group): void
    {
        $db   = Factory::getContainer()->get(DatabaseInterface::class);
        $make = static function () use ($db): Installer {
            $installer = new Installer();
            $installer->setDatabase($db);

            return $installer;
        };

        foreach ($make()->discover() as $found) {
            if ($found->type === 'plugin' && $found->folder === $group && $found->element === $this->name) {
                $found->store();

                // A second installer: the first one keeps what it looked at last.
                if (!$make()->discover_install((int) $found->extension_id)) {
                    throw new \RuntimeException('The files are written, but Joomla could not install them. Try Discover in the Extensions manager.');
                }

                $row = (object) ['extension_id' => (int) $found->extension_id, 'enabled' => 1];
                $db->updateObject('#__extensions', $row, 'extension_id');
                $this->publish('plg_' . $group . '_' . $this->name, 'plugins/' . $group . '/' . $this->name . '/media');

                return;
            }
        }

        throw new \RuntimeException('The files are written, but Joomla did not find the new plugin.');
    }

    /** Scripts go to the media folder. Joomla does this when a package is installed, but not after Discover. */
    private function publish(string $media, string $source): void
    {
        if (!is_dir(JPATH_ROOT . '/' . $source)) {
            return;
        }

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(JPATH_ROOT . '/' . $source, \FilesystemIterator::SKIP_DOTS)) as $file) {
            $path = 'media/' . $media . strtr(substr($file->getPathname(), \strlen(JPATH_ROOT . '/' . $source)), '\\', '/');
            is_file(JPATH_ROOT . '/' . $path) || $this->put($path, (string) file_get_contents($file->getPathname()));
        }
    }

    /**
     * @param array<string, string> $replace
     *
     * @return array<string, string>
     */
    private function stubs(string $kind, array $replace = []): array
    {
        $group    = $kind === 'app' ? 'JoomcckApps' : 'Joomcck';
        $replace += [
            '{{name}}'      => $this->name,
            '{{NAME}}'      => strtoupper($this->name),
            '{{type}}'      => $this->name,
            '{{Class}}'     => $this->className(),
            '{{Title}}'     => ucfirst(strtr($this->name, '_', ' ')),
            '{{vendor}}'    => $this->vendor,
            '{{plugin}}'    => $this->vendor . '\\Plugin\\' . $group . '\\' . $this->className(),
            '{{namespace}}' => $this->vendor . '\\Plugin\\' . $group . '\\' . $this->className() . '\\Extension',
            '{{script}}'    => 'plg_joomcck_' . $this->name . '/input.js',
            '{{month}}'     => date('Y-m'),
        ];
        $folder = \dirname(__DIR__) . '/stubs/' . $kind;
        $files  = [];

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($folder, \FilesystemIterator::SKIP_DOTS)) as $file) {
            $path                          = strtr(substr($file->getPathname(), \strlen($folder) + 1, -5), '\\', '/');
            $files[strtr($path, $replace)] = strtr(file_get_contents($file->getPathname()), $replace);
        }

        return $files;
    }

    private function className(): string
    {
        return str_replace(' ', '', ucwords(strtr($this->name, '_', ' ')));
    }

    /** The class name in lower case: that is how an App package finds the settings of a field. */
    private function fileName(): string
    {
        return strtolower($this->className());
    }

    private function put(string $path, string $content): void
    {
        $file = JPATH_ROOT . '/' . $path;

        if (!is_dir(\dirname($file)) && !mkdir(\dirname($file), 0755, true) && !is_dir(\dirname($file))) {
            throw new \RuntimeException('Cannot make the folder ' . \dirname($path));
        }

        if (file_put_contents($file, $content) === false) {
            throw new \RuntimeException('Cannot write ' . $path);
        }
    }
}
