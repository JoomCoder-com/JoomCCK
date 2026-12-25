<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Console\Joomcck\Command;

use JoomCoder\Component\Joomcck\Administrator\Developer\CodeCheck;
use Joomla\Console\Command\AbstractCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

\defined('_JEXEC') or die;

final class CheckCommand extends AbstractCommand
{
    protected static $defaultName = 'joomcck:check';

    protected function configure(): void
    {
        $this->setDescription('Check custom JoomCCK layouts, fields and App packages for old calls, unescaped output and unsafe code');
        $this->addArgument('path', InputArgument::OPTIONAL, 'A folder below the site; without it, all template overrides and all custom plugins');
        $this->setHelp("<info>%command.name%</info>\n<info>%command.name% plugins/joomcckapps/recipes</info>");
    }

    protected function doExecute(InputInterface $input, OutputInterface $output): int
    {
        $io    = new SymfonyStyle($input, $output);
        $check = new CodeCheck();
        $path  = $input->getArgument('path');

        if ($path !== null && !is_dir(JPATH_ROOT . '/' . $path) && !is_dir($path)) {
            $io->error('There is no folder ' . $path);

            return 1;
        }

        $folders  = $path !== null ? [is_dir(JPATH_ROOT . '/' . $path) ? JPATH_ROOT . '/' . $path : $path] : $check->customFolders();
        $problems = [];

        foreach ($folders as $folder) {
            array_push($problems, ...$check->folder($folder));
        }

        foreach ($problems as $problem) {
            $io->writeln(sprintf('%s:%d  %s', $problem['file'], $problem['line'], $problem['message']));
        }

        if ($problems !== []) {
            $io->error(\count($problems) . ' problem(s) found in ' . $check->files . ' file(s).');

            return 1;
        }

        $io->success('No problems found in ' . $check->files . ' file(s). A person still has to read the code before it goes live.');

        return 0;
    }
}
