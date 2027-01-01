<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Developer;

\defined('_JEXEC') or die;

/**
 * Reads custom PHP without running it and reports what is unsafe or belongs to JoomCCK 6. It finds the
 * usual mistakes, not every mistake: a person still has to read the code.
 */
final class CodeCheck
{
    /** What JoomCCK 6 code calls, and where to go in version 7. */
    private const OLD = [
        'JoomcckApi'          => 'use the component: $app->bootComponent(\'com_joomcck\')->finder()',
        'JMintFieldBase'      => 'extend FieldType, see docs/fields.md',
        'CFormField'          => 'extend FieldType, see docs/fields.md',
        'CFormFieldSelectable' => 'extend FieldType and add options()',
        'MModelBase'          => 'use the finder() and saver() of the component',
        'MModelList'          => 'use finder()->search()',
        'MControllerBase'     => 'fields and layouts have no controllers any more',
        'MRequest'            => 'use $app->getInput()',
        'MECAccess'           => 'use the policy() of the component',
        'ItemsStore'          => 'use the finder() of the component',
        'HTMLFormatHelper'    => 'use the $ui object of the layout',
        'CEventsHelper'       => 'listen to the JoomCCK events in a plugin',
        'CCommunityHelper'    => 'listen to the JoomCCK events in a plugin',
        'JFactory'            => 'use Joomla\CMS\Factory',
        'JText'               => 'use Joomla\CMS\Language\Text',
        'JHtml'               => 'use Joomla\CMS\HTML\HTMLHelper',
        'JHTML'               => 'use Joomla\CMS\HTML\HTMLHelper',
        'JRoute'              => 'use Joomla\CMS\Router\Route',
        'JRequest'            => 'use $app->getInput()',
        'JTable'              => 'use the saver() of the component',
        'JModelLegacy'        => 'use the finder() of the component',
    ];

    private const FORBIDDEN = [
        'eval', 'assert', 'create_function', 'unserialize', 'extract', 'parse_str', 'exec', 'shell_exec', 'system',
        'passthru', 'popen', 'proc_open', 'pcntl_exec',
    ];

    /** Functions and methods whose result can be printed as it is. */
    private const SAFE = [
        'escape', 'htmlspecialchars', 'htmlentities', 'json_encode', 'count', 'intval', 'floatval', 'number_format', 'round',
        // $ui, and the $form of filters: these return finished HTML, or a number.
        'field', 'change', 'render', 'renderfirst', 'data', 'filter', 'html', 'text', 'image', 'picture', 'countin', 'stars', 'starstext', 'taginput', 'lead', 'rest', 'icon', 'follow', 'messages', 'pages',
        // Joomla: texts of the site's own language files, and HTML made by Joomla.
        'renderfieldset', 'renderfield', 'getinput', 'getlabel', 'getpageslinks',
    ];

    private const SAFE_CLASSES = ['Text', 'HTMLHelper', 'Route', 'LayoutHelper', 'Uri'];

    /** How many files were read. */
    public int $files = 0;

    /** @return string[] Everything on this site that is not part of JoomCCK itself. */
    public function customFolders(): array
    {
        $folders = glob(JPATH_ROOT . '/templates/*/html/com_joomcck', GLOB_ONLYDIR) ?: [];

        $plugins = array_merge(
            glob(JPATH_ROOT . '/plugins/joomcck/*', GLOB_ONLYDIR) ?: [],
            glob(JPATH_ROOT . '/plugins/joomcckapps/*', GLOB_ONLYDIR) ?: []
        );

        foreach ($plugins as $folder) {
            $manifest = @simplexml_load_file($folder . '/' . basename($folder) . '.xml');

            if (!$manifest || (string) $manifest->author !== 'JoomCoder') {
                $folders[] = $folder;
            }
        }

        return $folders;
    }

    /** @return array<int, array{file: string, line: int, message: string}> */
    public function folder(string $folder): array
    {
        $problems = [];

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($folder, \FilesystemIterator::SKIP_DOTS)) as $file) {
            $path = strtr($file->getPathname(), '\\', '/');

            if (strtolower($file->getExtension()) === 'xml' && @simplexml_load_file($path) === false) {
                $problems[] = ['file' => $path, 'line' => 1, 'message' => 'This XML file has a mistake, so Joomla can\'t read it.'];
            }

            if (strtolower($file->getExtension()) === 'php') {
                $this->files++;

                foreach ($this->code((string) file_get_contents($path), (bool) preg_match('#/(layouts|html|tmpl)/#', $path)) as [$line, $message]) {
                    $problems[] = ['file' => $path, 'line' => $line, 'message' => $message];
                }
            }
        }

        $root = rtrim(strtr(JPATH_ROOT, '\\', '/'), '/') . '/';

        return array_map(static fn (array $problem) => ['file' => str_replace($root, '', $problem['file'])] + $problem, $problems);
    }

    /** @return array<int, array{int, string}> Line and message */
    public function code(string $code, bool $isLayout): array
    {
        try {
            $tokens = \PhpToken::tokenize($code, TOKEN_PARSE);
        } catch (\ParseError $error) {
            return [[$error->getLine(), 'PHP can\'t read this file: ' . $error->getMessage()]];
        }

        $tokens   = array_values(array_filter($tokens, static fn (\PhpToken $token) => !$token->is([T_WHITESPACE, T_COMMENT, T_DOC_COMMENT])));
        $problems = [];

        if (!preg_match('/defined\(\s*[\'"]_JEXEC[\'"]\s*\)\s*or\s+die/', $code)) {
            $problems[] = [1, 'Add "\defined(\'_JEXEC\') or die;" at the top: the file can be opened directly.'];
        }

        foreach ($tokens as $i => $token) {
            $name     = ltrim($token->text, '\\');
            $previous = $tokens[$i - 1] ?? null;
            $next     = $tokens[$i + 1] ?? null;

            if ($token->is(T_VARIABLE) && preg_match('/^\$(_(GET|POST|REQUEST|COOKIE|FILES|SERVER|ENV|SESSION)|GLOBALS)$/', $token->text)) {
                $problems[] = [$token->line, $token->text . ': read the request with $app->getInput(), which filters it.'];
            } elseif ($token->is([T_STRING, T_NAME_FULLY_QUALIFIED, T_NAME_QUALIFIED]) && isset(self::OLD[$name]) && !$previous?->is([T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_CLASS, T_FUNCTION, T_CONST])) {
                $problems[] = [$token->line, $name . ' is gone: ' . self::OLD[$name] . '.'];
            } elseif ($token->is([T_STRING, T_NAME_FULLY_QUALIFIED]) && \in_array(strtolower($name), self::FORBIDDEN, true) && $next?->text === '('
                && !$previous?->is([T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION])) {
                $problems[] = [$token->line, $name . '() is not safe in a field or layout.'];
            } elseif ($token->is(T_EVAL)) {
                $problems[] = [$token->line, 'eval() is not safe in a field or layout.'];
            } elseif ($token->is([T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE]) && str_contains($token->text, '#__js_res_')) {
                $problems[] = [$token->line, 'The #__js_res_ tables belong to JoomCCK 6. Read records with finder().'];
            } elseif ($token->is(T_STRING) && \in_array(strtolower($token->text), ['where', 'andwhere', 'orwhere', 'having', 'order', 'setquery', 'join', 'leftjoin', 'innerjoin', 'values'], true)
                && $previous?->is([T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR]) && $next?->text === '(' && $this->hasRawVariable($tokens, $i + 1)) {
                $problems[] = [$token->line, 'A variable goes into SQL as it is. Use ->bind(), or let ValueFilter write the condition.'];
            } elseif ($isLayout && $token->is([T_ECHO, T_OPEN_TAG_WITH_ECHO, T_PRINT]) && ($variable = $this->unescaped($tokens, $i + 1)) !== null) {
                $problems[] = [$token->line, $variable . ' is printed without $this->escape().'];
            }
        }

        return $problems;
    }

    /** The first variable printed outside a safe call, up to the end of the statement. */
    private function unescaped(array $tokens, int $i): ?string
    {
        $found = [];
        $depth = 0;
        $skip  = null;

        for ($count = \count($tokens); $i < $count; $i++) {
            $token = $tokens[$i];

            if ($depth === 0 && ($token->text === ';' || $token->is(T_CLOSE_TAG))) {
                break;
            }

            if (\in_array($token->text, ['(', '['], true)) {
                $depth++;

                if ($skip === null && $token->text === '(' && $this->isSafeCall($tokens, $i)) {
                    $skip = $depth;
                    // The object in $this->escape( or $ui->field( is not printed itself.
                    $found = array_filter($found, static fn (array $item) => $item['at'] < $i - 3);
                }
            } elseif (\in_array($token->text, [')', ']'], true)) {
                if ($skip === $depth) {
                    $skip = null;
                }

                $depth--;
            } elseif ($token->text === '?' && $skip === null) {
                // What stands before "?" is only tested. The short form "?:" prints it.
                if (($tokens[$i + 1] ?? null)?->text !== ':') {
                    $found = array_filter($found, static fn (array $item) => $item['depth'] < $depth);
                }
            } elseif ($skip === null && $token->is(T_VARIABLE) && !$this->isCast($tokens[$i - 1] ?? null)) {
                $found[] = ['at' => $i, 'depth' => $depth, 'name' => $token->text];
            }
        }

        return $found === [] ? null : reset($found)['name'];
    }

    private function isSafeCall(array $tokens, int $open): bool
    {
        $name     = $tokens[$open - 1] ?? null;
        $operator = $tokens[$open - 2] ?? null;

        if ($name?->is([T_INT_CAST, T_DOUBLE_CAST])) {
            return true;
        }

        if (!$name?->is([T_STRING, T_NAME_FULLY_QUALIFIED])) {
            return false;
        }

        if ($operator?->is(T_DOUBLE_COLON)) {
            $class = explode('\\', $tokens[$open - 3]->text);

            return \in_array(end($class), self::SAFE_CLASSES, true);
        }

        return \in_array(strtolower(ltrim($name->text, '\\')), self::SAFE, true);
    }

    private function isCast(?\PhpToken $token): bool
    {
        return $token !== null && $token->is([T_INT_CAST, T_DOUBLE_CAST, T_BOOL_CAST]);
    }

    /** Is a variable glued into the text of an SQL condition? Numbers cast with (int) and quoted values are fine. */
    private function hasRawVariable(array $tokens, int $open): bool
    {
        $depth = 0;
        $quote = null;

        for ($i = $open, $count = \count($tokens); $i < $count; $i++) {
            $token = $tokens[$i];

            if ($token->is([T_DOLLAR_OPEN_CURLY_BRACES, T_CURLY_OPEN]) || ($quote === null && $token->is(T_VARIABLE) && ($tokens[$i - 1] ?? null)?->is(T_ENCAPSED_AND_WHITESPACE))) {
                return true;
            }

            if ($token->text === '(') {
                $depth++;
                $name = strtolower(ltrim(($tokens[$i - 1] ?? null)?->text ?? '', '\\'));

                if ($quote === null && $i > $open && \in_array($name, ['quotename', 'quote', 'q', 'qn', 'intval', 'implode'], true)) {
                    $quote = $depth;
                }
            } elseif ($token->text === ')') {
                if ($quote === $depth) {
                    $quote = null;
                }

                if (--$depth === 0) {
                    return false;
                }
            } elseif ($token->text === '.' && $quote === null) {
                $before = $tokens[$i - 1] ?? null;
                $after  = $tokens[$i + 1] ?? null;
                $method = ($tokens[$i + 2] ?? null)?->is([T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR]);

                if (($after?->is(T_VARIABLE) && !$method) || ($before?->is(T_VARIABLE) && !$this->isCast($tokens[$i - 2] ?? null))) {
                    return true;
                }
            }
        }

        return false;
    }
}
