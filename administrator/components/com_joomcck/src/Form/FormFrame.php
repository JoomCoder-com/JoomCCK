<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Form;

use JoomCoder\Component\Joomcck\Administrator\Structure\Arrangement;

\defined('_JEXEC') or die;

/** What is around the questions of a form: its heading, a text for guests, and the buttons. */
final class FormFrame
{
    /** What a button does, with the text it has when nobody wrote one. */
    public const BUTTONS = [
        'save'    => 'COM_JOOMCCK_BUTTON_SAVE',
        'stay'    => 'COM_JOOMCCK_BUTTON_STAY',
        'another' => 'COM_JOOMCCK_BUTTON_ANOTHER',
        'copy'    => 'COM_JOOMCCK_BUTTON_COPY',
        'preview' => 'COM_JOOMCCK_PREVIEW',
        'cancel'  => 'JCANCEL',
    ];

    /** A form without one of these can't be saved. */
    public const SAVING = ['save', 'stay', 'another'];

    /** The buttons of a form where nobody chose any. */
    public const USUAL = ['save', 'preview', 'cancel'];

    public const PLACES = ['below', 'above', 'both'];

    public function __construct(private readonly Arrangement $form)
    {
    }

    /** @return string What is above the form, or '' for nothing */
    public function heading(string $usual): string
    {
        return match ($this->form->params->get('heading')) {
            'own'   => $this->form->text('heading_text') ?: $usual,
            'none'  => '',
            default => $usual,
        };
    }

    /** @return string HTML that was cleaned when it was saved, or '' */
    public function textForGuests(): string
    {
        return trim($this->form->text('guests_text'));
    }

    /** @return array<int, array{is: string, text: string}> An own text, or '' for the usual one */
    public function buttons(): array
    {
        $buttons = [];

        foreach ($this->form->rows('buttons') as $row) {
            if (isset(self::BUTTONS[$row['does'] ?? ''])) {
                $buttons[$row['does']] ??= ['is' => $row['does'], 'text' => (string) ($row['text'] ?? '')];
            }
        }

        // From a file or another program: a form can always be saved.
        return self::canSave($buttons) ? array_values($buttons) : self::usual();
    }

    /** @param array<array{is: string, text: string}> $buttons */
    public static function canSave(array $buttons): bool
    {
        return array_intersect(array_column($buttons, 'is'), self::SAVING) !== [];
    }

    /** @return array<int, array{is: string, text: string}> */
    public static function usual(): array
    {
        return array_map(static fn (string $is) => ['is' => $is, 'text' => ''], self::USUAL);
    }

    public function place(): string
    {
        $place = $this->form->params->get('buttons_place');

        return \in_array($place, self::PLACES, true) ? $place : self::PLACES[0];
    }
}
