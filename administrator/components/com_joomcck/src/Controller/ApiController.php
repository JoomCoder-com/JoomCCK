<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Controller;

use JoomCoder\Component\Joomcck\Administrator\Api\ApiError;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Session\Session;

\defined('_JEXEC') or die;

/** The one door of the management app: POST {action, data} with the form token in a header. */
class ApiController extends BaseController
{
    public function run(): void
    {
        [$status, $body] = $this->answer();

        $this->app->setHeader('status', (string) $status, true);
        $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $this->app->setHeader('Cache-Control', 'no-store', true);
        $this->app->sendHeaders();

        echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

        $this->app->close();
    }

    /** @return array{int, array} */
    private function answer(): array
    {
        // Not Session::checkToken(): that answers a new session with a redirect to the login page.
        $token = (string) $this->input->server->get('HTTP_X_CSRF_TOKEN', '', 'alnum');

        if ($this->input->getMethod() !== 'POST' || !hash_equals(Session::getFormToken(), $token)) {
            return [403, ['error' => Text::_('JINVALID_TOKEN')]];
        }

        try {
            $body = json_decode((string) file_get_contents('php://input'), true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [400, ['error' => 'Invalid JSON']];
        }

        if (!\is_array($body) || !\is_string($body['action'] ?? null) || !\is_array($body['data'] ?? [])) {
            return [400, ['error' => 'Invalid request']];
        }

        try {
            $component = $this->app->bootComponent('com_joomcck');
            $component->loadTexts($this->app->getLanguage());

            return [200, ['data' => $component->api()->run($body['action'], $body['data'] ?? [], $this->app->getIdentity())]];
        } catch (ApiError $error) {
            return [$error->getCode(), ['error' => $error->getMessage(), 'messages' => $error->messages, 'errors' => (object) $error->errors]];
        } catch (\Throwable $error) {
            Log::addLogger(['text_file' => 'com_joomcck.errors.php'], Log::ALL, ['com_joomcck']);
            Log::add($body['action'] . ': ' . $error->getMessage() . ' in ' . $error->getFile() . ':' . $error->getLine(), Log::ERROR, 'com_joomcck');

            return [500, ['error' => Text::_('COM_JOOMCCK_ERROR_SERVER')]];
        }
    }
}
