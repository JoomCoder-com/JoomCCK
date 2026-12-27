export interface Boot {
  api: string;
  token: string;
  site: string;
  structure: boolean;
  tags: boolean;
  comments: boolean;
  /** The state of the upgrade from version 6, or "none" when there is nothing to upgrade or it is not your job. */
  upgrade: 'none' | 'ready' | 'blocked' | 'running' | 'done';
  strings: Record<string, string>;
  /** What the parts of a form say; see src/forms. */
  texts: Record<string, string>;
}

let boot: Boot = { api: '', token: '', site: '', structure: false, tags: false, comments: false, upgrade: 'none', strings: {}, texts: {} };

export function setup(json: string): Boot {
  boot = JSON.parse(json) as Boot;

  return boot;
}

export const canBuild = (): boolean => boot.structure;
export const canManageTags = (): boolean => boot.tags;
export const canModerate = (): boolean => boot.comments;
export const upgradeState = (): Boot['upgrade'] => boot.upgrade;
export const setUpgradeState = (state: Boot['upgrade']): void => { boot.upgrade = state; };
export const siteUrl = (path: string): string => boot.site + path;

export const formTexts = (): Boot['texts'] => boot.texts;

/** A text in the user's language; %s and %d are filled in order. */
export function t(key: string, ...values: (string | number)[]): string {
  let index = 0;

  return (boot.strings[key] ?? key).replace(/%[sd]/g, (mark) => String(values[index++] ?? mark));
}

export class ApiError extends Error {
  constructor(
    public readonly status: number,
    message: string,
    public readonly messages: string[] = [],
    /** The same for a form: path of the question => messages. */
    public readonly errors: Record<string, string[]> = {},
  ) {
    super(message);
  }
}

export async function call<T>(action: string, data: Record<string, unknown> = {}): Promise<T> {
  let response: Response;

  try {
    response = await fetch(boot.api, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': boot.token },
      body: JSON.stringify({ action, data }),
    });
  } catch {
    throw new ApiError(0, t('ERROR_OFFLINE'));
  }

  let body: { data?: T; error?: string; messages?: string[]; errors?: Record<string, string[]> } = {};

  try {
    body = (await response.json()) as typeof body;
  } catch {
    throw new ApiError(response.status, t('ERROR_SERVER'));
  }

  if (!response.ok) throw new ApiError(response.status, body.error || t('ERROR_SERVER'), body.messages, body.errors);

  return body.data as T;
}
