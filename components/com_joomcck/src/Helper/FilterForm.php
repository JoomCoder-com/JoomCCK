<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Site\Helper;

use JoomCoder\Component\Joomcck\Administrator\Filter\Chosen;
use JoomCoder\Component\Joomcck\Administrator\Filter\Filter;
use JoomCoder\Component\Joomcck\Administrator\Form\Block;
use JoomCoder\Component\Joomcck\Administrator\Form\Condition;
use JoomCoder\Component\Joomcck\Administrator\Form\Icons;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;
use JoomCoder\Component\Joomcck\Administrator\Structure\Arrangement;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** One set of filters on a page: what its layouts need to draw it. */
final class FilterForm
{
    private static int $made = 0;

    /** Its id on the page. The same set can be there twice, for example in a module. */
    public readonly string $id;

    /** @var string[] The filters in it */
    private readonly array $paths;

    /** @var string[] Those that wait for another choice */
    private array $closed = [];

    /**
     * @param array<int, Block|Input> $parts
     * @param string                  $url   The list it is for
     * @param bool                    $isDraft In the preview of the builder, where every part can be found again
     */
    public function __construct(
        private readonly Ui $ui,
        public readonly Arrangement $set,
        public readonly Chosen $chosen,
        private readonly array $parts,
        private readonly string $url,
        private readonly bool $isDraft = false
    ) {
        $this->id    = 'jcck-filters-' . (++self::$made);
        $this->paths = $this->pathsIn($parts, false);

        if (Icons::areIn($parts)) {
            Factory::getApplication()->getDocument()->getWebAssetManager()->useStyle('com_joomcck.icons');
        }

        // What waits for something that waits itself is closed too.
        for ($i = 0; $i < 10; $i++) {
            $closed = $this->pathsIn($parts, true);

            if ($closed === $this->closed) {
                break;
            }

            $this->closed = $closed;
        }
    }

    /** Finished HTML: the layout filters/set-<alias>.php, or filters/set.php. */
    public function render(): string
    {
        return $this->ui->renderFirst(['filters.set-' . $this->set->alias, 'filters.set'], ['form' => $this, 'set' => $this->set]);
    }

    /** Where it sends people, without the part after the question mark: that is in hidden(). */
    public function action(): string
    {
        return (new Uri($this->url))->toString(['scheme', 'host', 'port', 'path']);
    }

    /** What else belongs into the address: the page, and what is chosen in other filters. @return array<string, string> */
    public function hidden(): array
    {
        return array_filter((new Uri($this->url))->getQuery(true), 'is_string') + $this->chosen->hidden($this->paths);
    }

    /** When a choice counts: "button", "live", or "computer" for live where the screen is large */
    public function applies(): string
    {
        $mode = (string) $this->set->params->get('apply', 'button');

        return \in_array($mode, ['live', 'computer'], true) ? $mode : 'button';
    }

    /** What is chosen without this set, as JSON for the script: the category of the page. */
    public function known(): string
    {
        return json_encode((object) array_filter(['category' => $this->trail()]), JSON_THROW_ON_ERROR);
    }

    /** How many of its filters are in use. */
    public function used(): int
    {
        return \count(array_filter(array_diff($this->paths, ['search', 'sort']), fn (string $path) => $this->chosen->get($path) !== null));
    }

    /** Can people take something back here? */
    public function isUsed(): bool
    {
        return array_filter(array_diff($this->paths, ['sort']), fn (string $path) => $this->chosen->get($path) !== null) !== [];
    }

    /** The address without what is chosen in this set. */
    public function clearUrl(): string
    {
        $chosen = $this->chosen;

        foreach (array_diff($this->paths, ['sort']) as $path) {
            $chosen = $chosen->without($path);
        }

        return $this->ui->address($chosen, $this->url);
    }

    /** On a phone, do the filters open on top of the page? Not when there is nothing but the words to search for. */
    public function hasSheet(): bool
    {
        return (int) $this->set->params->get('sheet', 1) === 1 && !$this->isDraft && \count($this->paths) > ($this->leads() ? 1 : 0);
    }

    /** The words to search for, when they come first: they stay on the page when the others open on top of it. */
    public function lead(): string
    {
        return $this->leads() ? $this->html([$this->parts[0]]) : '';
    }

    /** Everything after lead(). */
    public function rest(): string
    {
        return $this->html(\array_slice($this->parts, $this->leads() ? 1 : 0));
    }

    /** Finished HTML of the icon of a part, or '' without one. */
    public function icon(mixed $name): string
    {
        return Icons::html($name);
    }

    /** Finished HTML of these parts. @param array<int, Block|Input> $parts */
    public function html(array $parts): string
    {
        return implode('', array_map(fn (Block|Input $part) => $part instanceof Input ? $this->filter($part) : $this->block($part), $parts));
    }

    private function leads(): bool
    {
        $first = $this->parts[0] ?? null;

        return $first instanceof Input && $first->path() === 'search' && $first->condition() === null;
    }

    private function block(Block $block): string
    {
        $html = $this->ui->renderFirst(
            ['filters.part.' . $block->kind(), 'filters.part.column'],
            ['form' => $this, 'props' => $block->props(), 'parts' => $block->children]
        );

        return $this->wrap($html, $block->condition(), '', $block->key());
    }

    private function filter(Input $input): string
    {
        $path   = $input->path();
        $filter = $this->chosen->filters->get($path);
        $name   = $filter->name();
        $word   = strtr(str_starts_with($path, 'fields.') ? substr($path, 7) : $path, ',', '-');
        $value  = $path === 'sort' ? [$this->chosen->sort()] : $this->chosen->get($path) ?? ($filter->kind === Filter::TEXT ? '' : []);
        $offers = $input->offered($this->valueOf(...));
        $id     = $this->id . '-' . $word;
        $data   = [
            'form'    => $this,
            'filter'  => $filter,
            'input'   => $input,
            'id'      => $id,
            'name'    => $name,
            'value'   => $value,
            // With "word", what an address says; "isChosen"; and "isOffered", which can change while people choose.
            'choices' => array_map(static fn (array $choice) => [
                'word'      => (string) ($choice['word'] ?? $choice['value']),
                'text'      => (string) $choice['text'],
                'level'     => (int) ($choice['level'] ?? 0),
                'isChosen'  => \is_array($value) && \in_array($choice['value'], $value, true),
                'isOffered' => $offers === null || \in_array($choice['value'], $offers, true),
            ] + $choice, $filter->choices()),
            'several' => $input->isMultiple(),
            'label'   => $input->labelText(),
            'help'    => $input->helpText(),
            // For the aria-describedby of what people use, when there is a help text.
            'about'   => $input->helpText() === '' ? '' : $id . '-help',
        ];

        $layouts = [str_starts_with($path, 'fields.') ? 'fields.' . $word . '.filter' : 'filters.' . $word];
        $types   = array_unique(array_column($filter->fields, 'fieldType'));

        // A field type with a layout of its own knows best, but only until somebody chooses another look.
        if (\count($types) === 1 && !$input->prop('chose_look')) {
            $layouts[] = 'fields.' . $types[0] . '.filter';
        }

        $data['control'] = $this->ui->renderFirst([...$layouts, 'filters.style.' . $input->prop('look', 'select')], $data);

        if ($input->isMultiple() && $input->prop('match') !== $filter->match) {
            $data['control'] .= '<input type="hidden" name="' . $name . '[match]" value="' . $input->prop('match') . '">';
        }

        $only = $input->jsonSerialize()['only'] ?? [];

        return $this->wrap($this->ui->renderFirst(['filters.filter-' . $word, 'filters.filter'], $data), $input->condition(), $only === [] ? '' : self::json($only), $path);
    }

    /** The rules are around a part, so no layout has to know about them. What is closed is not sent. */
    private function wrap(string $html, ?Condition $when, string $only, string $key): string
    {
        if ($html === '' || ($when === null && $only === '' && !$this->isDraft)) {
            return $html;
        }

        $isShown = $when === null || $when->met($this->valueOf(...));

        return '<div class="jcck-when"'
            . ($when === null ? '' : ' data-jcck-when="' . htmlspecialchars(self::json($when), ENT_QUOTES, 'UTF-8') . '"')
            . ($only === '' ? '' : ' data-jcck-only="' . htmlspecialchars($only, ENT_QUOTES, 'UTF-8') . '"')
            . ($this->isDraft ? ' data-jcck-key="' . htmlspecialchars($key, ENT_QUOTES, 'UTF-8') . '"' : '')
            . ($isShown ? '' : ' hidden') . '>'
            . ($when === null ? $html : '<fieldset class="jcck-lock" role="none"' . ($isShown ? '' : ' disabled') . '>' . $html . '</fieldset>')
            . '</div>';
    }

    /** What a rule is about. What is closed counts as not chosen. */
    private function valueOf(string $path): string|array|null
    {
        $value = \in_array($path, $this->closed, true) ? null : $this->chosen->get($path);

        return $path === 'category' ? [...(array) $value, ...$this->trail()] : $value;
    }

    /** The category of this page, and those above it: a rule about "Restaurants" is also about what is below. @return string[] */
    private function trail(): array
    {
        $here = $this->ui->category;

        return $here === null ? [] : array_map('strval', array_column($this->ui->categories()->trail($here->id), 'id'));
    }

    /** @param array<int, Block|Input> $parts @return string[] */
    private function pathsIn(array $parts, bool $onlyClosed, bool $isClosed = false): array
    {
        $paths = [];

        foreach ($parts as $part) {
            $isOut = $isClosed || ($onlyClosed && $part->condition()?->met($this->valueOf(...)) === false);

            if ($part instanceof Block) {
                array_push($paths, ...$this->pathsIn($part->children, $onlyClosed, $isOut));
            } elseif (!$onlyClosed || $isOut) {
                $paths[] = $part->path();
            }
        }

        return $paths;
    }

    private static function json(mixed $data): string
    {
        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
