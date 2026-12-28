/** What the builder and the preview of a set of filters say to each other. */
export type FilterMessage =
  | { type: 'jcck-ready' }
  | { type: 'jcck-filters'; sealed: string; alias: string; isNarrow: boolean }
  | { type: 'jcck-show'; part: string }
  | { type: 'jcck-pick'; part: string };
