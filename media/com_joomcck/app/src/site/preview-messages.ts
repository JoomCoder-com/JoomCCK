/** A language of the website the preview can speak. */
export interface Language { tag: string; title: string; isRtl: boolean }

/** What the builder and the preview say to each other. The page gets the draft from the server, by its seal. */
export type PreviewMessage =
  | { type: 'jcck-ready' }
  | { type: 'jcck-draw'; sealed: string; alias: string; isNarrow: boolean; language?: Language }
  | { type: 'jcck-show'; part: string; path: string }
  | { type: 'jcck-pick'; part: string };

/** What was sealed, as the website draws it now. Nothing when that does not work, or when there is a newer draft. */
export async function drawnBy(address: string, sealed: string, isLatest: () => boolean): Promise<Response | null> {
  const response = await fetch(address, { method: 'POST', body: new URLSearchParams({ draft: sealed }) });
  return response.ok && isLatest() ? response : null;
}

export function dress(root: HTMLElement, { alias, isNarrow, language }: PreviewMessage & { type: 'jcck-draw' }): void {
  root.className = `com-joomcck jcck-page jcck-app-${alias}${isNarrow ? ' jcck-preview-narrow' : ''}`;
  if (!language) return;
  root.lang = language.tag;
  root.dir = language.isRtl ? 'rtl' : 'ltr';
}
