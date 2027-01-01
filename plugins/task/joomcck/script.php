<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use JoomCoder\Component\Joomcck\Administrator\Activity\MessageMailer;
use JoomCoder\Component\Joomcck\Administrator\Activity\Rounds;
use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Log\Log;
use Joomla\Database\DatabaseInterface;

/** Makes what belongs to the plugin in other parts of Joomla: the task itself, and the template of its mails. */
return new class () implements InstallerScriptInterface {
    private const MINUTES = 5;

    public function install(InstallerAdapter $adapter): bool
    {
        $this->addTemplate();

        try {
            $this->addTask();
        } catch (\Throwable $error) {
            Log::add('JoomCCK sends its mails with a scheduled task, and it could not be made: ' . $error->getMessage()
                . '. Add a task of the type "JoomCCK: messages and dates" in System, Scheduled Tasks.', Log::WARNING, 'jerror');
        }

        return true;
    }

    public function update(InstallerAdapter $adapter): bool
    {
        $this->addTemplate();

        return true;
    }

    public function uninstall(InstallerAdapter $adapter): bool
    {
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $tasks = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('id'))
                ->from($db->quoteName('#__scheduler_tasks'))
                ->where($db->quoteName('type') . ' = ' . $db->quote('joomcck.tell'))
        )->loadColumn();

        foreach ($tasks as $id) {
            $this->tasks()->getTable()->delete((int) $id);
        }

        $db->setQuery($db->createQuery()->delete($db->quoteName('#__mail_templates'))->where($db->quoteName('template_id') . ' = ' . $db->quote('com_joomcck.messages')))->execute();

        return true;
    }

    public function preflight(string $type, InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function postflight(string $type, InstallerAdapter $adapter): bool
    {
        return true;
    }

    /** People write their own texts in System, Mail Templates. What is here are the names of the usual ones. */
    private function addTemplate(): void
    {
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->createQuery()
            ->select('COUNT(*)')
            ->from($db->quoteName('#__mail_templates'))
            ->where($db->quoteName('template_id') . ' = ' . $db->quote(MessageMailer::TEMPLATE))
            ->where($db->quoteName('language') . " = ''");

        if ((int) $db->setQuery($query)->loadResult() > 0) {
            return;
        }

        $row = (object) [
            'template_id' => MessageMailer::TEMPLATE,
            'extension'   => 'com_joomcck',
            'language'    => '',
            'subject'     => 'COM_JOOMCCK_MAIL_MESSAGES_SUBJECT',
            'body'        => 'COM_JOOMCCK_MAIL_MESSAGES_BODY',
            'htmlbody'    => 'COM_JOOMCCK_MAIL_MESSAGES_HTMLBODY',
            'attachments' => '',
            'params'      => json_encode(['tags' => array_map(strtolower(...), MessageMailer::TAGS)]),
        ];
        $db->insertObject('#__mail_templates', $row);
    }

    private function addTask(): void
    {
        $model = $this->tasks();
        $isOk  = $model->save([
            'title'           => 'JoomCCK: messages and dates',
            'type'            => Rounds::TASK,
            'execution_rules' => ['rule-type' => 'interval-minutes', 'interval-minutes' => self::MINUTES, 'exec-day' => '1', 'exec-time' => '00:00'],
            'state'           => 1,
            'params'          => [],
        ]);

        if (!$isOk) {
            throw new \RuntimeException($model->getError() ?: 'unknown');
        }
    }

    private function tasks(): \Joomla\CMS\MVC\Model\AdminModel
    {
        return Factory::getApplication()->bootComponent('com_scheduler')->getMVCFactory()->createModel('Task', 'Administrator', ['ignore_request' => true]);
    }
};
