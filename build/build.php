<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

/**
 * Builds dist/pkg_joomcck_v<version>.zip: php build/build.php 7.0.0-dev1
 * Run "npm run build" in media/com_joomcck/app first.
 */

/** Says what is wrong, and lets a script that called this one know it too. */
function stop(string $reason): never
{
    fwrite(STDERR, $reason . "\n");
    exit(1);
}

$version = $argv[1] ?? '7.0.0-dev';

if (!preg_match('/^7\.\d+\.\d+(-[a-z0-9.]+)?$/', $version)) {
    stop("Not a 7.x version: $version");
}

$root = dirname(__DIR__);
$dist = $root . '/dist';
@mkdir($dist);
chdir($root);

foreach (['js/com_joomcck.app.js', 'js/com_joomcck.site.js', 'js/com_joomcck.forms.js', 'js/com_joomcck.vue.js', 'js/manifest.json', 'css/app.css', 'css/site.css'] as $file) {
    is_file("media/com_joomcck/$file") || stop("Missing media/com_joomcck/$file: build the app first.");
}

// Scripts of yesterday with the PHP of today are two halves that don't fit together.
$built = filemtime('media/com_joomcck/js/manifest.json');

foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator('media/com_joomcck/app/src', FilesystemIterator::SKIP_DOTS)) as $file) {
    $file->getMTime() <= $built || stop(strtr($file->getPathname(), '\\', '/') . ' is newer than the built scripts: run "npm run build" in media/com_joomcck/app first.');
}

// Every script that ships must be in the manifest, or the update cleanup would delete it.
$known = array_map(static fn (array $chunk) => basename($chunk['file']), json_decode(file_get_contents('media/com_joomcck/js/manifest.json'), true));

foreach (glob('media/com_joomcck/js/*.js') as $file) {
    in_array(basename($file), $known, true) || stop("$file is not in manifest.json");
}

/** @param array<string, string> $sources Folder or file on disk => path in the zip */
function pack_zip(string $target, array $sources, string $version): string
{
    @unlink($target);
    $zip = new ZipArchive();
    $zip->open($target, ZipArchive::CREATE) === true || stop("Cannot write $target");

    $add = static function (string $file, string $as) use ($zip, $version): void {
        $content = file_get_contents($file);
        $zip->addFromString($as, str_ends_with($file, '.xml') ? str_replace('##VERSION##', $version, $content) : $content);
    };

    foreach ($sources as $source => $as) {
        if (is_file($source)) {
            $add($source, $as);
            continue;
        }

        is_dir($source) || stop("Missing $source");

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS)) as $file) {
            $add($file->getPathname(), ltrim($as . '/' . strtr(substr($file->getPathname(), strlen($source) + 1), '\\', '/'), '/'));
        }
    }

    $zip->close();

    return $target;
}

$admin = 'administrator/components/com_joomcck';
$parts = [pack_zip("$dist/com_joomcck.zip", [
    "$admin/joomcck.xml"                 => 'joomcck.xml',
    $admin                               => 'admin',
    'components/com_joomcck'             => 'site',
    'media/com_joomcck/css'              => 'media/css',
    'media/com_joomcck/js'               => 'media/js',
    'media/com_joomcck/themes'           => 'media/themes',
    'media/com_joomcck/joomla.asset.json' => 'media/joomla.asset.json',
], $version)];

// Joomla itself may be in this folder too: see build/dev-site.sh.
foreach (array_unique(array_merge(glob('plugins/joomcck*/*', GLOB_ONLYDIR), glob('plugins/*/joomcck*', GLOB_ONLYDIR))) as $plugin) {
    $parts[] = pack_zip("$dist/plg_" . basename(dirname($plugin)) . '_' . basename($plugin) . '.zip', [$plugin => ''], $version);
}

foreach (glob('modules/mod_joomcck*', GLOB_ONLYDIR) as $module) {
    $parts[] = pack_zip("$dist/" . basename($module) . '.zip', [$module => ''], $version);
}

// Every plugin and module in the tree ships, and the package names no other.
preg_match_all('/>((?:plg|mod)_\w+\.zip)</', file_get_contents('pkg_joomcck.xml'), $named);
$built = array_values(array_filter(array_map('basename', $parts), static fn (string $name) => !str_starts_with($name, 'com_')));
$wrong = array_merge(array_diff($named[1], $built), array_diff($built, $named[1]));
$wrong === [] || stop('pkg_joomcck.xml and plugins/ or modules/ differ: ' . implode(', ', $wrong));

$sources = ['pkg_joomcck.xml' => 'pkg_joomcck.xml', 'script.php' => 'script.php', 'language/en-GB/pkg_joomcck.sys.ini' => 'language/en-GB/pkg_joomcck.sys.ini'];

foreach ($parts as $part) {
    $sources[$part] = 'packages/' . basename($part);
}

$package = pack_zip("$dist/pkg_joomcck_v$version.zip", $sources, $version);
array_map('unlink', $parts);

echo $package, ' ', round(filesize($package) / 1024), " KB\n";
