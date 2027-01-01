// The browser and the server have to agree about what may be answered, and about when a question is shown.
import { registerHooks } from 'node:module';
import { met } from '../../media/com_joomcck/app/src/forms/conditions.ts';
import { wrongIn } from '../../media/com_joomcck/app/src/forms/rules.ts';
import { php } from '../lib/cli.mjs';

// The app leaves the ending of its files out, which Node wants to have.
registerHooks({ resolve: (name, context, next) => next(/^\.\/\w+$/.test(name) && context.parentURL?.endsWith('.ts') ? `${name}.ts` : name, context) });
const { askedIn, isBlank } = await import('../../media/com_joomcck/app/src/forms/rows.ts');

const TRIES = [
  ['min_length', 3, ['ab', 'abc', 'äöü', '👍👍', '👍👍👍']], ['max_length', 3, ['abc', 'abcd', 'äöü', '👍👍👍', '👍👍👍👍', ['ab', 'abcd']]],
  ['pattern', '^[A-Z]{2}\\d+$', ['AB12', 'ab12', 'AB']], ['pattern', '^a~b/c$', ['a~b/c', 'ab']], ['pattern', '^\\p{L}+$', ['Fès', 'a1']],
  ['number', null, ['1', '-1', '1.5', '1,5', '1.', '.5', '1e3', '0x1', 'abc', '1 000', '١٢', '1234567890123456', '+1']],
  ['min', 2, ['2', '1.99', '1,99', '-3', '10', 'abc']], ['max', 2.5, ['2.5', '2,5', '2.51', '-3']],
  ['decimals', 2, ['1', '1.25', '1,25', '1.255', '1.250', '1,2500']], ['decimals', 0, ['1', '1.0', '1.5']],
  ['email', null, ['me@example.com', 'nobody', 'a@b', '@example.com', 'a b@example.com', 'me@']],
  ['link', null, ['https://example.com', 'http://example.com/a?b=c#d', 'https://example.com/caf\u00e9', 'https://b\u00fccher.example/', 'HTTPS://EXAMPLE.COM', 'javascript:alert(1)', 'data:text/html,x', 'ftp://example.com', 'https://example.com/a b', 'https://example.com/"onclick="x', 'https://example.com/<b>', 'example.com', '//example.com', 'https://', 'https:example.com', 'http:///x', 'java\nscript:alert(1)']],
  ['address', null, ['images/a.jpg', '/images/my photo.jpg', 'images/a.jpg#joomlaImage://local-images/a.jpg?width=1&height=2', 'https://example.com/a.jpg', '10:20.jpg', 'javascript:alert(1)', 'JavaScript:alert(1)', 'data:text/html,x', '//example.com/a.jpg', '\\\\example.com\\a.jpg', '/\\example.com', 'images/a".jpg', 'images/<b>.jpg', 'java\nscript:alert(1)', 'https://']],
  ['date', null, ['2027-02-28', '2027-02-29', '2028-02-29', '2027-2-8', '28.02.2027', '2027-13-01', '2027-02-28x']],
  ['moment', null, ['2027-02-28T10:30', '2027-02-29T10:30', '2027-02-28', '2027-02-28T10:30:00', '2027-02-28T25:00', '2027-02-28T10:75']],
  ['min_items', 2, [['a', 'b'], ['a'], ['a', ''], 'a']], ['max_items', 2, [['a', 'b'], ['a', 'b', 'c'], ['a', 'b', ''], [{ url: 'x' }, { url: 'y' }]]],
];
const VALUES = { kind: 'flat', kinds: ['flat', 'house'], none: [], empty: '', price: '9,50', zero: '0', word: 'abc' };
const LEAVES = [
  ['is', 'kind', ['flat']], ['is', 'kind', ['house', 'flat']], ['is', 'kinds', ['house']], ['is', 'none', ['flat']], ['is', 'nothing', ['x']], ['not', 'kind', ['flat']], ['not', 'kinds', ['room']], ['not', 'empty', ['x']],
  ['filled', 'zero', []], ['filled', 'none', []], ['filled', 'empty', []], ['blank', 'nothing', []], ['blank', 'kinds', []], ['above', 'price', ['9']], ['above', 'price', ['9.5']], ['above', 'word', ['1']], ['above', 'none', ['-1']],
  ['below', 'price', ['10']], ['below', 'zero', ['1']], ['below', 'word', ['1']], ['below', 'empty', ['1']],
];

// What is sent => what is left of it, and where a mistake is.
const FORMS = {
  'a flat with all answers': [{ kind: 'flat', price: '5', floor: '2' }, { price: '5', floor: '2' }, []],
  'a question that is not shown is not saved': [{ kind: 'house', price: '5', floor: '2', garden: 'Large' }, { price: undefined, floor: undefined, garden: 'Large' }, []],
  'a required question is required when it is shown': [{ kind: 'flat', garden: 'Large' }, { garden: undefined }, ['price']],
  'also inside a box': [{ kind: 'house' }, {}, ['garden']],
  'every mistake is named, with the row': [{ kind: 'boat', people: [{ name: 'Sara' }, { name: '', phone: '1' }] }, {}, ['kind', 'people.1.name']],
  'empty rows are left out, and too many refused': [{ kind: 'flat', price: 1, people: [{}, { name: 'A' }, { name: ' ' }, { name: 'B' }, { name: 'Too long' }] }, {}, ['people', 'people.2.name']],
  'strange shapes are no answers': [{ kind: ['flat'], price: { a: 1 }, people: 'x', other: 1 }, { other: undefined }, ['kind']],
};

// A row => the questions it shows, and where a mistake is; null for one nobody filled in.
const ROWS = {
  'nothing': [{}, null],
  'only what it starts with': [{ type: 'text', more: '0', params: { max: '5' }, links: [{ open: '1' }] }, null],
  'another kind is something': [{ type: 'number' }, ['label', 'type', 'more', 'note', 'links', 'params.decimals'], ['label', 'note', 'params.decimals']],
  'the kind it starts with': [{ label: 'A' }, ['label', 'type', 'more', 'note', 'links', 'params.max'], []],
  'a kind that does not exist': [{ label: 'A', type: 'x' }, ['label', 'type', 'more', 'note', 'links'], ['type']],
  'no kind': [{ label: 'A', type: '' }, ['label', 'type', 'more', 'note', 'links'], ['type']],
  'answers of another kind': [{ label: 'A', type: 'number', note: 'x', params: { max: '20', hint: 'big', decimals: '2' } }, ['label', 'type', 'more', 'note', 'links', 'params.decimals'], []],
  'a rule in the row': [{ label: 'A', more: '1' }, ['label', 'type', 'more', 'why', 'note', 'links', 'params.max'], ['why']],
  'a rule about one that a rule shows': [{ label: 'A', more: '1', why: 'x' }, ['label', 'type', 'more', 'why', 'how', 'note', 'links', 'params.max'], []],
  'one that is not shown counts as not answered': [{ label: 'A', more: '0', why: 'x', how: 'y' }, ['label', 'type', 'more', 'note', 'links', 'params.max'], []],
  'a rule of a box': [{ label: 'A', params: { max: '10', hint: 'big' } }, ['label', 'type', 'more', 'note', 'links', 'params.max', 'params.hint', 'params.size'], ['params.size']],
  'the box is closed': [{ label: 'A', params: { max: '9', hint: 'big' } }, ['label', 'type', 'more', 'note', 'links', 'params.max'], []],
  'a kind with a rule about all': [{ label: 'A', type: 'number', more: '1', why: 'x', note: 'x', params: { decimals: '9' } }, ['label', 'type', 'more', 'why', 'how', 'note', 'links', 'params.decimals', 'params.unit'], ['params.decimals']],
  'only rows inside': [{ links: [{}, { url: 'https://example.com', open: '0' }] }, ['label', 'type', 'more', 'note', 'links', 'params.max'], ['label']],
};

export default async function ({ site, check }) {
  const rules = TRIES.flatMap(([name, option, values]) => values.map((value) => [name, option, value]));
  const conditions = [...LEAVES, ['all', LEAVES[0], LEAVES[2]], ['all', LEAVES[0], LEAVES[5]], ['any', LEAVES[5], LEAVES[0]], ['any', LEAVES[5], ['all', LEAVES[0], LEAVES[9]]]];
  const answer = await php(site, 'rules.php', JSON.stringify({ rules, conditions, values: VALUES, forms: Object.values(FORMS).map(([values]) => values), rows: Object.values(ROWS).map(([row]) => row) }));
  const server = JSON.parse(answer.raw || '{}');
  check('the server answers', server.rules?.length === rules.length, answer.text);

  const strict = [];
  const loose = [];
  rules.forEach(([name, option, value], i) => {
    const isFine = wrongIn({ is: 'text', rules: [[name, option, 'wrong']] }, value) === null;
    if (isFine !== server.rules[i]) (isFine ? loose : strict).push(`${name} ${JSON.stringify(value)}`);
  });
  check('the browser never refuses what the server takes', strict.length === 0, strict.join(' | '));
  check('and lets nothing through that the server refuses', loose.length === 0, loose.join(' | '));

  Object.entries(FORMS).forEach(([name, [, values, errors]], i) => {
    const got = server.read?.[i];
    const isSame = Object.entries(values).every(([key, value]) => (got?.values[key] || undefined) === value);
    check(name, isSame && got.errors.sort().join() === errors.join(), JSON.stringify(got));
  });

  const input = server.things?.inputs.things;
  const pathsIn = (row, before = '') => Object.entries(row ?? {}).flatMap(([name, value]) => (value && typeof value === 'object' && !Array.isArray(value) ? pathsIn(value, `${before}${name}.`) : [before + name]));
  Object.entries(ROWS).forEach(([name, [row, shown, errors]], i) => {
    const { values, errors: found } = server.rows[i];
    const theirs = values.things.length ? pathsIn(values.things[0]).sort().join() : null;
    check(`a row on the server: ${name}`, theirs === (shown && shown.toSorted().join()) && found.sort().join() === (errors ?? []).map((path) => `things.0.${path}`).join(), JSON.stringify(server.rows[i]));

    const asked = askedIn(input, row, 'things.0');
    const answerTo = (path) => path.split('.').reduce((place, key) => place?.[key], row) ?? asked[path].start ?? '';
    const missing = Object.keys(asked).filter((path) => asked[path].required && answerTo(path) === '').concat(Object.keys(asked).filter((path) => answerTo(path) !== '' && wrongIn(asked[path], answerTo(path)) !== null));
    // Whether a choice exists is only asked on the server: a page can't send another one.
    const same = (errors ?? []).filter((path) => path !== 'type' || row.type === '');
    check(`and in the browser: ${name}`, isBlank(input, row) === (shown === null) && (shown === null || (Object.keys(asked).sort().join() === theirs && missing.sort().join() === same.join())), `${isBlank(input, row)} ${Object.keys(asked)} ${missing}`);
  });
  check('a question in a row knows its whole path', askedIn({ inputs: { label: { is: 'text', languages: ['languages.de-DE.label'] } } }, {}, 'things.3').label.languages.join() === 'things.3.languages.de-DE.label');

  const other = conditions.filter((rule, i) => met(rule, (path) => VALUES[path]) !== server.conditions[i]);
  check('both show the same questions', other.length === 0, JSON.stringify(other));
}
