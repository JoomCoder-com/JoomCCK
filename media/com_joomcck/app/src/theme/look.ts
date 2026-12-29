// How a theme comes out on a page of the website: its colours as they are in the end, and which are hard to read.
import type { InjectionKey, Ref } from 'vue';

export type Scheme = 'light' | 'dark';
export const SCHEMES: Scheme[] = ['light', 'dark'];

/** What the inputs of the editor know about the theme. */
export interface Look {
  /** What an empty answer stands for: name => light and dark */
  base: Record<string, [string, string]>;
  /** "accent.dark" => "#9db8ff" */
  colors: Record<string, string>;
}
export const LOOK: InjectionKey<Ref<Look>> = Symbol('look');

/** Texts and edges, what is behind them, and the contrast WCAG 2.2 AA asks for. */
const PAIRS: [front: string, back: string, wanted: number][] = [
  ['text', 'page', 4.5], ['text', 'surface', 4.5], ['muted', 'surface', 4.5], ['accent', 'surface', 4.5], ['accent-text', 'accent', 4.5],
  ['field-text', 'field', 4.5], ['field-border', 'surface', 3], ['focus', 'surface', 3], ['danger', 'surface', 4.5],
];

export interface Weak { scheme: Scheme; front: string; back: string; is: number; wanted: number }

type Color = [red: number, green: number, blue: number];

function light(color: Color): number {
  const [red, green, blue] = color.map((part) => part / 255).map((part) => (part <= 0.04045 ? part / 12.92 : ((part + 0.055) / 1.055) ** 2.4)) as Color;
  return 0.2126 * red + 0.7152 * green + 0.0722 * blue;
}

function contrast(one: Color, two: Color): number {
  const [low, high] = [light(one), light(two)].sort((a, b) => a - b) as [number, number];
  return (high + 0.05) / (low + 0.05);
}

const hex = (color: Color): string => `#${color.map((part) => part.toString(16).padStart(2, '0')).join('')}`;

/** The site template has its own switch for light and dark, and the theme can follow it. */
export function setScheme(page: Document, scheme: Scheme): void {
  Object.assign(page.documentElement.dataset, { bsTheme: scheme, colorScheme: scheme });
}

/** Paints colours over each other and says what comes out. */
function painter(page: Document): (...layers: string[]) => Color {
  const canvas = Object.assign(page.createElement('canvas'), { width: 1, height: 1 }).getContext('2d', { willReadFrequently: true })!;

  return (...layers) => {
    for (const layer of ['#fff', ...layers]) {
      canvas.fillStyle = layer;
      canvas.fillRect(0, 0, 1, 1);
    }
    return [...canvas.getImageData(0, 0, 1, 1).data].slice(0, 3) as Color;
  };
}

/** What a CSS colour is in the end, for the element it stands in. */
function ask(parent: Element, color: string): string {
  const probe = parent.appendChild(parent.ownerDocument.createElement('i'));
  Object.assign(probe.style, { color, forcedColorAdjust: 'none' });
  const found = parent.ownerDocument.defaultView!.getComputedStyle(probe).color;
  probe.remove();
  return found;
}

/** What the site template has behind everything: the page of the browser, <html> and <body>. */
function ground(page: Document): string[] {
  const { documentElement: html, body, defaultView: view } = page;
  return [ask(html, 'Canvas'), view!.getComputedStyle(html).backgroundColor, view!.getComputedStyle(body).backgroundColor];
}

/** Does the site template get darker when it is told to? Many have no dark version. */
export function canBeDark(page: Document): boolean {
  const mix = painter(page);
  const { bsTheme, colorScheme } = page.documentElement.dataset;
  const [bright, dark] = SCHEMES.map((scheme) => {
    setScheme(page, scheme);
    return light(mix(...ground(page)));
  }) as [number, number];

  for (const [name, value] of Object.entries({ bsTheme, colorScheme })) {
    if (value === undefined) delete page.documentElement.dataset[name];
    else page.documentElement.dataset[name] = value;
  }

  return dark < bright;
}

/**
 * Only the browser knows what "color-mix(in srgb, currentColor 74%, transparent)" is in the end, so it is asked: with
 * an element nobody sees, on the page itself. All of it happens before anything is drawn again.
 *
 * @param schemes Those that can happen on this page
 * @param follows Do light and dark come from the template? Then the template is behind everything, and its text on it.
 */
export function measure(page: Document, css: Record<Scheme, string>, names: string[], schemes: Scheme[], follows: boolean): { colors: Record<string, string>; weak: Weak[] } {
  const root = page.querySelector('.com-joomcck')!;
  const mix = painter(page);
  const sheet = new (page.defaultView as unknown as typeof globalThis).CSSStyleSheet();
  // A copy: the list itself would change with what is set below.
  const before = [...page.adoptedStyleSheets];
  const colors: Record<string, string> = {};
  const weak: Weak[] = [];
  page.adoptedStyleSheets = [sheet];

  for (const scheme of schemes) {
    sheet.replaceSync(css[scheme]);
    setScheme(page, scheme);

    const colorOf = (name: string): string => ask(root, `var(--jcck-${name})`);
    const back = follows ? ground(page) : [colorOf('page')];
    const surface = [...back, colorOf('surface')];
    const backs: Record<string, string[]> = { page: back, surface, field: [...surface, colorOf('field')], accent: [...surface, colorOf('accent')] };

    for (const name of names) colors[`${name}.${scheme}`] = hex(mix(...(name === 'page' ? [] : surface), colorOf(name)));

    for (const [front, behind, wanted] of PAIRS) {
      const seen = follows && front === 'text' ? ask(root, 'currentColor') : colorOf(front);
      const is = contrast(mix(...backs[behind]!, seen), mix(...backs[behind]!));
      if (is < wanted) weak.push({ scheme, front, back: behind, is, wanted });
    }
  }

  page.adoptedStyleSheets = before;

  return { colors, weak };
}
