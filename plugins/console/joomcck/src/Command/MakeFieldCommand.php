<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Plugin\Console\Joomcck\Command;

use JoomCoder\Plugin\Console\Joomcck\Scaffold;
use Joomla\Console\Command\AbstractCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

\defined('_JEXEC') or die;

final class MakeFieldCommand extends AbstractCommand
{
    protected static $defaultName = 'joomcck:make:field';

    protected function configure(): void
    {
        $this->setDescription('Make a JoomCCK field type, ready to edit');
        $this->addArgument('name', InputArgument::REQUIRED, 'Lower case letters, digits and "_", for example stars');
        $this->addOption('vendor', null, InputOption::VALUE_REQUIRED, 'Your PHP namespace, for example Acme', 'MySite');
        $this->addOption('app', null, InputOption::VALUE_REQUIRED, 'Add it to this App package instead of making a plugin of its own');
        $this->setHelp("<info>%command.name% stars --vendor=Acme</info>\n<info>%command.name% stars --app=recipes</info>");
    }

    protected function doExecute(InputInterface $input, OutputInterface $output): int
    {
        $io  = new SymfonyStyle($input, $output);
        $app = $input->getOption('app');

        try {
            $scaffold = new Scaffold((string) $input->getArgument('name'), (string) $input->getOption('vendor'));

            if ($app === null) {
                $folder = $scaffold->write('joomcck', $scaffold->field());
                $scaffold->install('joomcck');
            } else {
                $folder = $scaffold->addFieldTo((string) $app);
            }
        } catch (\Throwable $error) {
            $io->error($error->getMessage());

            return 1;
        }

        $io->success('The field is ready to use: ' . $folder);
        $io->listing([
            'Its class says how a value is entered, checked, stored and shown.',
            'Its script draws what people fill in. On this site it is used from the media folder; the package has its own copy in media/.',
            'Its settings are a Joomla form XML below forms/, its layouts are below layouts/fields/.',
            'Check your code: php cli/joomla.php joomcck:check ' . $folder,
        ]);

        return 0;
    }
}
