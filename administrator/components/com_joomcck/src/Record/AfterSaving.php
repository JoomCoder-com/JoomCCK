<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Record;

use JoomCoder\Component\Joomcck\Administrator\Access\Policy;
use JoomCoder\Component\Joomcck\Administrator\Fields\FieldRegistry;
use JoomCoder\Component\Joomcck\Administrator\Fields\Storage;
use JoomCoder\Component\Joomcck\Administrator\Form\Filling;
use JoomCoder\Component\Joomcck\Administrator\Structure\AppDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\Arrangement;
use JoomCoder\Component\Joomcck\Administrator\Structure\FieldDefinition;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use JoomCoder\Component\Joomcck\Administrator\Structure\Translations;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Mail\MailerFactoryInterface;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/** What a form says when it was saved, and who gets a mail about it. */
final class AfterSaving
{
    /** What a text can hold besides the answers. */
    public const WORDS = ['title', 'link', 'app', 'user'];

    /** The settings of a form that are such texts. */
    public const TEXTS = ['after_text', 'mail_subject', 'mail_text'];

    public function __construct(
        private readonly StructureRepository $structure,
        private readonly FieldRegistry $registry,
        private readonly Policy $policy,
        private readonly MailerFactoryInterface $mailers
    ) {
    }

    /**
     * @param Record $record As it is stored
     *
     * @return string The own message of the form as HTML, or ''
     */
    public function message(Arrangement $form, AppDefinition $app, Record $record, User $user, string $link): string
    {
        $text = trim($form->text('after_text'));

        return $text === '' ? '' : nl2br(htmlspecialchars($this->filled($text, $this->structure, $app, $record, $user, $user, $link), ENT_QUOTES, 'UTF-8'), false);
    }

    /** The record is saved already, so nothing that goes wrong here may look like a mistake of the person. */
    public function mail(Arrangement $form, AppDefinition $app, Record $record, bool $isNew, User $user, string $link): void
    {
        $settings = $form->params->toArray();

        if (!\in_array($settings['mail_when'] ?? '', ['both', $isNew ? 'new' : 'edit'], true) || !Factory::getApplication()->get('mailonline', true)) {
            return;
        }

        $subject = Text::_($isNew ? 'COM_JOOMCCK_MAIL_NEW' : 'COM_JOOMCCK_MAIL_CHANGED');
        // People whose address is in the form get the text of the website; who saved it reads the language of this page.
        $textFor = static fn (string $name, ?User $reader, string $usual): string => trim($reader === null ? (string) ($settings[$name] ?? '') : $form->text($name)) ?: $usual;
        // Who builds the form chose the answers for these people.
        $readers = array_fill_keys(array_filter(array_column((array) ($settings['mail_to'] ?? []), 'address')), null);

        if ((int) ($settings['mail_author'] ?? 0) === 1 && !$user->guest && $user->email !== '') {
            $readers += [$user->email => $user];
        }

        $usual = $this->structure->plain();

        foreach ($readers as $address => $reader) {
            $structure = $reader === null ? $usual : $this->structure;

            try {
                $mailer = $this->mailers->createMailer();
                $mailer->addRecipient($address);
                $mailer->setSubject($this->filled($textFor('mail_subject', $reader, $subject), $structure, $app, $record, $user, $reader, $link));
                $mailer->setBody($this->filled($textFor('mail_text', $reader, Text::_('COM_JOOMCCK_MAIL_TEXT')), $structure, $app, $record, $user, $reader, $link));
                $mailer->send();
            } catch (\Throwable $error) {
                Log::add('Mail about record ' . $record->id . ': ' . $error->getMessage(), Log::ERROR, 'com_joomcck');
            }
        }
    }

    /**
     * @param StructureRepository $structure Says what things are called: in the language of the page, or as they were typed
     * @param User                $user      Who saved it
     * @param User|null           $reader    Whoever reads it only gets answers they may see; nobody means the owner of
     *                                       the website
     */
    private function filled(string $text, StructureRepository $structure, AppDefinition $app, Record $record, User $user, ?User $reader, string $link): string
    {
        $fields = array_column($structure->fieldsOf($record->typeId), null, 'name');

        return Filling::replaced(Translations::words($text), function (string $path) use ($structure, $app, $record, $user, $reader, $link, $fields): string {
            $field = str_starts_with($path, 'fields.') ? $fields[substr($path, \strlen('fields.'))] ?? null : null;

            return match (true) {
                $path === 'title' => $record->title,
                $path === 'link'  => $link,
                $path === 'app'   => Translations::words($structure->app($app->id)->title ?? $app->title),
                $path === 'user'  => $user->guest ? Text::_('COM_JOOMCCK_GUEST') : $user->name,
                $field === null || ($reader !== null && !$this->policy->canViewField($reader, $field)) => '',
                default           => $this->answer($field, $record->value($field->name)),
            };
        });
    }

    /** @param string[] $values */
    private function answer(FieldDefinition $field, array $values): string
    {
        $type = $this->registry->get($field->fieldType);

        return match (true) {
            $type === null                     => '',
            // What a page would make a link or a picture of.
            $type->storage() === Storage::Data => implode(', ', array_filter(array_map($type->plainText(...), $values), 'strlen')),
            default                            => implode(', ', $type->display($values, $field)),
        };
    }
}
