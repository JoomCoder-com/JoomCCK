<?php

/**
 * Answers for tests/e2e/rules.mjs what the rules and conditions of the server say: php rules.php <site folder>, cases on stdin.
 */

use JoomCoder\Component\Joomcck\Administrator\Form\Answers;
use JoomCoder\Component\Joomcck\Administrator\Form\Condition;
use JoomCoder\Component\Joomcck\Administrator\Form\Block;
use JoomCoder\Component\Joomcck\Administrator\Form\CoreRule;
use JoomCoder\Component\Joomcck\Administrator\Form\Form;
use JoomCoder\Component\Joomcck\Administrator\Form\Input;

PHP_SAPI === 'cli' || exit;
define('_JEXEC', 1);
define('JPATH_BASE', $argv[1]);
require JPATH_BASE . '/includes/defines.php';
require JPATH_BASE . '/includes/framework.php';
JLoader::registerNamespace('JoomCoder\\Component\\Joomcck\\Administrator', JPATH_ADMINISTRATOR . '/components/com_joomcck/src');

$build = static function (array $rule) use (&$build): Condition {
    if ($rule[0] === 'all' || $rule[0] === 'any') {
        $parts = array_map($build, array_slice($rule, 1));

        return $rule[0] === 'any' ? array_shift($parts)->or(...$parts) : array_shift($parts)->and(...$parts);
    }

    [$name, $path, $values] = $rule;

    return match ($name) {
        'is'     => Condition::is($path, ...$values),
        'not'    => Condition::isNot($path, ...$values),
        'filled' => Condition::filled($path),
        'blank'  => Condition::blank($path),
        'above'  => Condition::above($path, (float) $values[0]),
        'below'  => Condition::below($path, (float) $values[0]),
    };
};
['rules' => $rules, 'conditions' => $conditions, 'values' => $values, 'forms' => $forms, 'rows' => $rows] = json_decode(stream_get_contents(STDIN), true);

// A price that is only asked for a flat, a floor that is only asked with a price, and a box for houses.
$form = static fn (): Form => new Form(
    Input::choice('kind')->options(['flat' => 'Flat', 'house' => 'House'])->required(),
    Input::number('price')->label('Price')->showWhen('kind', 'flat')->required()->min(1),
    Input::number('floor')->showWhen(Condition::filled('price')),
    Block::box('House', Input::text('garden')->label('Garden')->required())->showWhen('kind', 'house'),
    Input::rows('people', Input::text('name')->label('Name')->required()->max(5), Input::text('phone'))->max(2)
);
// Rows of two kinds, with rules between their questions, and rows inside of them.
$things = static fn (): Form => new Form(
    Input::rows(
        'things',
        Input::text('label')->label('Label')->required(),
        Input::menu('type')->options(['text' => 'Text', 'number' => 'Number'])->required()->default('text'),
        Input::toggle('more'),
        Input::text('why')->label('Why')->showWhen('more', true)->required(),
        Input::text('how')->showWhen('why'),
        Input::text('note')->label('Note')->required(Condition::is('type', 'number')),
        Input::rows('links', Input::link('url')->label('Address')->required(), Input::toggle('open', true))
    )->kinds('type', [
        'text'   => [
            Input::number('params.max')->default(5)->min(1),
            Block::box('Hint', Input::text('params.hint'), Input::text('params.size')->showWhen('params.hint', 'big')->required())->showWhen(Condition::above('params.max', 9)),
        ],
        'number' => [Input::number('params.decimals')->label('Decimals')->required()->max(6), Input::text('params.unit')->showWhen('more', true)],
    ])
);
$read = static function (array $raw, ?callable $of = null) use ($form): array {
    $answers = ($of ?? $form)()->read($raw);

    return ['values' => $answers->all(), 'errors' => array_keys($answers->errors())];
};

echo json_encode([
    'form'       => json_decode(json_encode($form()->fill([]))),
    'read'       => array_map($read, $forms),
    'things'     => json_decode(json_encode($things()->fill([]))),
    'rows'       => array_map(static fn (array $row) => $read(['things' => [$row]], $things), $rows),
    'rules'      => array_map(static fn (array $case) => (new CoreRule($case[0], $case[1], 'wrong'))->check($case[2], new Answers()) === null, $rules),
    'conditions' => array_map(static fn (array $rule) => $build($rule)->met(static fn (string $path) => $values[$path] ?? null), $conditions),
]);
