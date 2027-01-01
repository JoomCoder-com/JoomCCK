<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Console\Joomcck\Command;

use Joomla\CMS\Factory;
use Joomla\Console\Command\AbstractCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

\defined('_JEXEC') or die;

/** Copies the data of JoomCCK 6, for sites that are too big for a browser window. */
final class UpgradeCommand extends AbstractCommand
{
    protected static $defaultName = 'joomcck:upgrade';

    protected function configure(): void
    {
        $this->setDescription('Copy the data of JoomCCK 6 into JoomCCK 7. The old tables are only read');
        $this->addOption('check', null, InputOption::VALUE_NONE, 'Only show what would happen');
        $this->addOption('undo', null, InputOption::VALUE_NONE, 'Remove what was copied, so it can start again');
        $this->setHelp("<info>%command.name% --check</info>\n<info>%command.name%</info>  goes on where it stopped\n<info>%command.name% --undo</info>");
    }

    protected function doExecute(InputInterface $input, OutputInterface $output): int
    {
        $io        = new SymfonyStyle($input, $output);
        $language  = Factory::getApplication()->getLanguage();
        $component = Factory::getApplication()->bootComponent('com_joomcck');
        $component->loadTexts($language);
        $migrator = $component->migrator();
        $state    = $migrator->state();

        if ($input->getOption('check')) {
            return $this->check($io, $migrator, $state);
        }

        if ($input->getOption('undo')) {
            if ($io->confirm($language->_('COM_JOOMCCK_UI_UPGRADE_AGAIN_ASK'), false)) {
                $migrator->undo();
                $io->success('State: ' . $migrator->state());

                return 0;
            }

            return 1;
        }

        if ($state === 'done') {
            $io->success($language->_('COM_JOOMCCK_UI_UPGRADE_DONE'));

            return 0;
        }

        try {
            do {
                $migrator->run(5);

                foreach ($migrator->progress() as $name => $step) {
                    $io->writeln(sprintf('%s: %d / %d', $name, $step->done, $step->total), OutputInterface::VERBOSITY_VERBOSE);
                }
            } while ($migrator->state() === 'running');
        } catch (\InvalidArgumentException $error) {
            $io->error($error->getMessage());

            return 1;
        }

        foreach ($migrator->progress() as $name => $step) {
            $io->writeln(sprintf('%s: %d of %d', $name, $step->done, $step->total));
        }

        $io->listing(array_column($migrator->notes(), 'text'));
        $io->success($language->_('COM_JOOMCCK_UI_UPGRADE_DONE_HELP'));

        return 0;
    }

    private function check(SymfonyStyle $io, object $migrator, string $state): int
    {
        $io->writeln('State: ' . $state);

        if ($state === 'none') {
            return 0;
        }

        foreach ($migrator->conflicts() as $table => $count) {
            if ($state === 'blocked') {
                $io->writeln(sprintf('%s: %d ids are used in both versions', $table, $count));
            }
        }

        $preview = $migrator->preview();
        $io->writeln(sprintf(
            '%d Apps, %d categories, %d content types, %d fields, %d records, %d comments, %d files',
            $preview['apps'],
            $preview['categories'],
            $preview['types'],
            $preview['fields'],
            $preview['records'],
            $preview['comments'],
            $preview['files']
        ));
        $io->table(['Version 6', 'Fields', 'Version 7'], array_map(
            static fn (array $kind) => [$kind['type'], $kind['fields'], $kind['becomes'] ?? 'kept until a field type is installed'],
            $preview['fieldTypes']
        ));

        return $state === 'blocked' ? 1 : 0;
    }
}
