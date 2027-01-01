<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Activity;

use JoomCoder\Component\Joomcck\Administrator\Extension\OtherLanguage;
use JoomCoder\Component\Joomcck\Site\Helper\RouteHelper;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Joomla\CMS\Language\LanguageHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Mail\MailerFactoryInterface;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\User\User;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseInterface;
use PHPMailer\PHPMailer\PHPMailer;

\defined('_JEXEC') or die;

/** Sends people what is new for them: everything in one mail, as often as they want, in their language. */
final class MessageMailer
{
    public const TEMPLATE = 'com_joomcck.messages';

    /** What the mail template can say. MESSAGES is a list: TEXT, URL, DATE and QUOTES (with QUOTE) are for each of them. */
    public const TAGS = ['NAME', 'SUMMARY', 'COUNT', 'SITENAME', 'LISTURL', 'SETTINGSURL', 'STOPURL', 'MESSAGES', 'TEXT', 'URL', 'DATE', 'QUOTES', 'QUOTE'];

    /** So many are in one mail. The others are on the website. */
    private const MOST = 50;

    /** After so many mails in a row that did not get out, the mail server has a problem, and not these people. */
    private const MOST_WRONG = 3;

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly MessageStore $store,
        private readonly MessageReader $reader,
        private readonly UserFactoryInterface $users,
        private readonly MailerFactoryInterface $mailers,
        private readonly LanguageFactoryInterface $languages,
        private readonly OtherLanguage $other
    ) {
    }

    /** Can mails be sent from here? A mail needs the address of the website, and the command line may not know it. */
    public static function hasAddress(): bool
    {
        return Uri::getInstance(Uri::root())->getHost() !== 'joomla.invalid';
    }

    /** @return array{sent: int, failed: int, isMore: bool} */
    public function send(int $end): array
    {
        $sent = $failed = $inRow = 0;

        if (!Factory::getApplication()->get('mailonline', true) || !self::hasAddress()) {
            return ['sent' => 0, 'failed' => 0, 'isMore' => false];
        }

        while (($people = $this->store->due(100)) !== []) {
            foreach ($people as $id) {
                if (time() >= $end) {
                    return ['sent' => $sent, 'failed' => $failed, 'isMore' => true];
                }

                try {
                    $sent += (int) $this->sendTo($this->users->loadUserById($id));
                    $inRow = 0;
                } catch (\Throwable $error) {
                    $failed++;
                    $this->store->failed($id);
                    Log::add('Mail with messages for user ' . $id . ': ' . $error->getMessage(), Log::ERROR, 'com_joomcck');

                    if (++$inRow === self::MOST_WRONG) {
                        return ['sent' => $sent, 'failed' => $failed, 'isMore' => false];
                    }
                }
            }
        }

        return ['sent' => $sent, 'failed' => $failed, 'isMore' => false];
    }

    /** @return bool Was there something to say? */
    private function sendTo(User $person): bool
    {
        $tag = $this->languageOf($person);

        return $this->other->in($tag, function () use ($person, $tag): bool {
            ['ids' => $ids, 'items' => $items] = $this->store->waiting((int) $person->id, self::MOST);
            $told = array_values(array_filter($this->reader->tell($items, $person), static fn (ToldMessage $one) => !$one->isGone));

            // Taken before it is sent, so two that send at the same moment don't send it twice.
            if (!$this->store->take($ids) || $told === []) {
                return false;
            }

            try {
                $this->mail($person, $tag, $told, \count($ids) - \count($items));
            } catch (\Throwable $error) {
                $this->store->giveBack($ids);

                throw $error;
            }

            $this->store->sent((int) $person->id);

            return true;
        });
    }

    /** @param ToldMessage[] $told @param int $others How many more there are on the website */
    private function mail(User $person, string $tag, array $told, int $others): void
    {
        $cms      = Factory::getApplication();
        $count    = \count($told) + $others;
        $list     = self::absolute(RouteHelper::messages());
        $zone     = $person->getParam('timezone') ?: $cms->get('offset', 'UTC');
        $messages = array_map(static fn (ToldMessage $one) => [
            'URL'    => $one->url === '' ? $list : self::absolute($one->url),
            'DATE'   => HTMLHelper::_('date', $one->message->created, Text::_('DATE_FORMAT_LC2'), $zone),
            'TEXT'   => $one->text,
            'QUOTES' => $one->quote === '' ? [] : [['QUOTE' => $one->quote]],
        ], $told);

        if ($others > 0) {
            $messages[] = ['URL' => $list, 'DATE' => '', 'TEXT' => Text::plural('COM_JOOMCCK_N_MORE_MESSAGES', $others), 'QUOTES' => []];
        }

        $stop   = StopLink::of((int) $person->id);
        $mailer = $this->mailers->createMailer();

        // The button "Unsubscribe" of mail programs. It sends a form to this address, and nobody has to open the website.
        if ($mailer instanceof PHPMailer) {
            $mailer->addCustomHeader('List-Unsubscribe', '<' . $stop . '>');
            $mailer->addCustomHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
            $mailer->addCustomHeader('Auto-Submitted', 'auto-generated');
        }

        // Joomla 6.0 takes the first three, and newer versions want all of them.
        $mail = new MessageMail(self::TEMPLATE, $tag, $mailer, $this->languages, $this->db);
        $data = [
            'NAME'        => $person->name,
            'SUMMARY'     => $count === 1 ? mb_strimwidth($told[0]->text, 0, 150, '…') : Text::plural('COM_JOOMCCK_N_NEW_MESSAGES', $count),
            'COUNT'       => (string) $count,
            'SITENAME'    => (string) $cms->get('sitename'),
            'LISTURL'     => $list,
            'SETTINGSURL' => self::absolute(RouteHelper::messages(['show' => 'settings'])),
            'STOPURL'     => $stop,
            'MESSAGES'    => $messages,
        ];
        $mail->addTemplateData($data);
        $mail->addTemplateData($data, true);
        $mail->addRecipient($person->email, $person->name);

        if (!$mail->send()) {
            throw new \RuntimeException('The mail was not taken.');
        }
    }

    private function languageOf(User $person): string
    {
        $known = LanguageHelper::getKnownLanguages(JPATH_SITE);
        $usual = (string) ComponentHelper::getParams('com_languages')->get('site', 'en-GB');

        foreach ([$this->store->choice((int) $person->id)->language, (string) $person->getParam('language', '')] as $tag) {
            if ($tag !== '' && isset($known[$tag])) {
                return $tag;
            }
        }

        return $usual;
    }

    private static function absolute(string $url): string
    {
        return Uri::getInstance(Uri::root())->toString(['scheme', 'host', 'port']) . $url;
    }
}
