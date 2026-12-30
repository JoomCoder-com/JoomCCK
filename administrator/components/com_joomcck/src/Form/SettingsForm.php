<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Form;

use JoomCoder\Component\Joomcck\Administrator\Structure\Translations;

\defined('_JEXEC') or die;

/**
 * The form of something that has settings: an App, a content type, a field, a category. What is not sent stays as it
 * is, what is hidden is kept for when it shows again, and answers have the type they are stored with.
 */
final class SettingsForm implements \JsonSerializable
{
    private readonly Form $form;

    /**
     * @param Form                 $basic  In one language
     * @param array<string, mixed> $stored As they are now; nothing for something new
     * @param string               $at     Where its texts in other languages are kept
     */
    public function __construct(private readonly Form $basic, array $stored = [], private readonly string $at = 'params.' . Translations::KEY)
    {
        $this->form = $form = $this->in($stored);
        $known      = new Answers();

        foreach ($form->inputs as $path => $input) {
            if (($value = Answers::dig($stored, $path)) !== null) {
                $known->set($path, $input->known($value));
            }
        }

        $form->fill($known->all());
    }

    public function value(string $path): mixed
    {
        return $this->form->value($path);
    }

    /** @param array<string, mixed> $sent */
    public function change(array $sent): Answers
    {
        // A file can have texts in a language this website does not have yet.
        $form = $this->in($this->form->values(), $sent);
        $all  = new Answers();

        foreach ($form->inputs as $path => $input) {
            $all->set($path, Answers::dig($sent, $path) ?? $this->value($path));
        }

        $answers = $form->read($all->all());

        foreach ($form->inputs as $path => $input) {
            if ($input->isMisshapen(Answers::dig($sent, $path))) {
                $answers->refuse($path, $input->invalidText());
                continue;
            }

            if ($answers->isSkipped($path)) {
                $answers->set($path, $this->hidden($input, $all));
            }

            if (!$answers->isRefused($path)) {
                $answers->set($path, $input->typed($answers->get($path)));
            }
        }

        $texts = Translations::written($answers->get($this->at, []));
        $texts === [] ? $answers->drop($this->at) : $answers->set($this->at, $texts);

        return $answers;
    }

    /**
     * The answers that say who can do something. Every setting with a view level is named like this, also those of
     * field types: access, access_view, submit_access.
     *
     * @return string[] Paths
     */
    public function levels(): array
    {
        return array_keys(array_filter(
            $this->form->inputs,
            static fn (Input $input, string $path) => $input->isLevel() || preg_match('/(^|\.)(access(_[a-z_]+)?|[a-z_]+_access)$/', $path) === 1,
            ARRAY_FILTER_USE_BOTH
        ));
    }

    /** With what only Joomla can draw, by path. */
    public function jsonSerialize(): array
    {
        $drawn = array_map(
            fn (Input $input) => MediaPicker::html($input, $this->value($input->path())),
            array_filter($this->form->inputs, static fn (Input $input) => $input->is === 'media')
        );

        return $this->form->jsonSerialize() + ['drawn' => (object) $drawn];
    }

    /** With a question for every language of the website, and for those there is something in already. */
    private function in(array ...$known): Form
    {
        $texts = array_merge([], ...array_map(fn (array $values) => (array) Answers::dig($values, $this->at), $known));

        return $this->basic->translated(Translations::languages($texts), $this->at);
    }

    /** Nobody sees it now, so nobody could put a mistake right: a wrong one stays as it was. */
    private function hidden(Input $input, Answers $all): mixed
    {
        $value = $input->clean($all->get($input->path()));
        $found = new Answers();
        $input->check($value, $input->path(), $found);

        return $found->errors() === [] ? $value : $input->clean($this->value($input->path()));
    }
}
