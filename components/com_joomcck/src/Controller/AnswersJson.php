<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Controller;

use JoomCoder\Component\Joomcck\Administrator\Access\AccessDenied;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Session\Session;

\defined('_JEXEC') or die;

/** For tasks that a script on the page asks. */
trait AnswersJson
{
    /** Often only the session is over: with the new token the script tries once more. */
    private function demandToken(): void
    {
        if (!$this->checkToken('post', false)) {
            $this->answer(403, ['errors' => ['' => [Text::_('JINVALID_TOKEN_NOTICE')]], 'token' => Session::getFormToken()]);
        }
    }

    /** Does some work for a script on the page, and tells it what went wrong. */
    private function attempt(callable $work): mixed
    {
        try {
            return $work();
        } catch (AccessDenied) {
            $this->answer(403, ['errors' => ['' => [Text::_($this->app->getIdentity()->guest ? 'COM_JOOMCCK_ERROR_SESSION' : 'JERROR_ALERTNOAUTHOR')]]]);
        } catch (\LengthException) {
            $this->answer(413, ['errors' => ['' => [Text::_('COM_JOOMCCK_FORM_FAILED')]]]);
        } catch (\Throwable $error) {
            Log::add('A form: ' . $error->getMessage() . ' in ' . $error->getFile() . ':' . $error->getLine(), Log::ERROR, 'com_joomcck');
            $this->answer($error->getCode() === 404 ? 404 : 500, ['errors' => ['' => [Text::_($error->getCode() === 404 ? 'COM_JOOMCCK_ERROR_NOT_FOUND' : 'COM_JOOMCCK_ERROR_SERVER')]]]);
        }
    }

    /** Joomla shows the messages on the next page. */
    private function keepMessages(): void
    {
        $this->app->getSession()->set('application.queue', $this->app->getMessageQueue());
    }

    private function answer(int $status, array $body): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        $this->app->close();
        exit;
    }
}
