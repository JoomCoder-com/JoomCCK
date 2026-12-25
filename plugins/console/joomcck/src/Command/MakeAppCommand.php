<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Console\Joomcck\Command;

use JoomCoder\Plugin\Console\Joomcck\Scaffold;
use Joomla\CMS\Factory;
use Joomla\Console\Command\AbstractCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

\defined('_JEXEC') or die;

final class MakeAppCommand extends AbstractCommand
{
    protected static $defaultName = 'joomcck:make:app';

    protected function configure(): void
    {
        $this->setDescription('Make a JoomCCK App package with its own layouts and a field, ready to edit');
        $this->addArgument('name', InputArgument::REQUIRED, 'Lower case letters, digits and "_", for example recipes');
        $this->addOption('vendor', null, InputOption::VALUE_REQUIRED, 'Your PHP namespace, for example Acme', 'MySite');
        $this->addOption('from', null, InputOption::VALUE_REQUIRED, 'The id of an App on this site to start from, with its layouts from the site template');
        $this->setHelp("<info>%command.name% recipes --vendor=Acme</info>\n<info>%command.name% recipes --from=3</info>");
    }

    protected function doExecute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            $scaffold = new Scaffold((string) $input->getArgument('name'), (string) $input->getOption('vendor'));
            $from     = $input->getOption('from');
            $files    = $from === null ? $scaffold->app() : $this->from((int) $from, $scaffold);
            $folder   = $scaffold->write('joomcckapps', $files);
            $scaffold->install('joomcckapps');
        } catch (\Throwable $error) {
            $io->error($error->getMessage());

            return 1;
        }

        $io->success('The App package is ready: ' . $folder);
        $io->listing([
            'app.json holds its content types, fields and settings.',
            'layouts/ holds its pages. Copy a file from components/com_joomcck/layouts/ to change more of them.',
            'src/Field/ holds its own fields. Add one: php cli/joomla.php joomcck:make:field <name> --app=' . $scaffold->name,
            'Make an App from it in JoomCCK > New App.',
            'Check your code: php cli/joomla.php joomcck:check ' . $folder,
        ]);

        return 0;
    }

    /** @return array<string, string> */
    private function from(int $appId, Scaffold $scaffold): array
    {
        $component = Factory::getApplication()->bootComponent('com_joomcck');
        $app       = $component->structure()->app($appId) ?? throw new \RuntimeException('There is no App with the id ' . $appId . '.');
        $files     = $scaffold->app(false);
        $blueprint = $component->blueprint($appId);

        unset($blueprint['package'], $blueprint['app']['alias']);
        $files['app.json'] = json_encode($blueprint, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";

        foreach (glob(JPATH_ROOT . '/templates/*/html/com_joomcck/apps/' . $app->alias, GLOB_ONLYDIR) ?: [] as $folder) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($folder, \FilesystemIterator::SKIP_DOTS)) as $file) {
                $files['layouts/' . strtr(substr($file->getPathname(), \strlen($folder) + 1), '\\', '/')] = file_get_contents($file->getPathname());
            }
        }

        return $files;
    }
}
