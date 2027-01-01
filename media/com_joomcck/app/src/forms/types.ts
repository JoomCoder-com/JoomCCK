/** What the server says about a form: see Form, Block and Input in administrator/components/com_joomcck/src/Form. */
export type Operator = 'is' | 'not' | 'filled' | 'blank' | 'above' | 'below';
export type Condition = ['all' | 'any', ...Condition[]] | [Operator, string, string[]];

/** Name, option and text of a rule. */
export type Rule = [string, unknown, string];

export interface Option { value: string; text: string; level?: number; closed?: boolean }

export interface InputSchema {
  is: string;
  label?: string;
  help?: string;
  placeholder?: string;
  required?: true | Condition;
  when?: Condition;
  /** Can people not change it? Always, or when this is true. */
  lock?: true | Condition;
  /** What it is filled in with: choices, or a text in pieces, where a list has the path of an answer, or its text.
   *  A secret one holds what this person may not see: only the server fills it in. */
  fill?: { value?: string | string[]; parts?: (string | [path: string, text?: string])[]; secret?: true; when?: Condition }[];
  /** Which of the options are offered. */
  only?: { options: string[]; when?: Condition }[];
  rules?: Rule[];
  options?: Option[];
  multiple?: true;
  props?: Record<string, unknown>;
  /** Rows only: the questions of one, by their path in it, and those a row of some kind has in addition. */
  inputs?: Record<string, InputSchema>;
  kinds?: { by: string; inputs: Record<string, Record<string, InputSchema>> };
  /** In a row: the answer it starts with. The answers of a form have theirs from the server. */
  start?: unknown;
  /** Settings only: the paths of the same text in the other languages of the website. */
  languages?: string[];
}

export interface BlockSchema {
  is: string;
  path?: string;
  props?: Record<string, unknown>;
  when?: Condition;
  blocks?: BlockSchema[];
  /** Which one it is in the form builder. */
  key?: string;
}

/** One of the tabs or steps, for the part that draws them. Its content is in the slot "page-0", "page-1" and so on. */
export interface FormPage { title: string; icon: string; isShown: boolean; paths: string[] }

export interface FormSchema {
  blocks: BlockSchema[];
  inputs: Record<string, InputSchema>;
  values: Record<string, unknown>;
  /** For something new: what the answers were before anything was filled in. */
  first?: Record<string, unknown>;
  /** HTML of what only Joomla can draw, by path. On a page of the website it is in <template> elements instead. */
  drawn?: Record<string, string>;
}

/** What a form needs to be drawn. */
export interface FormSettings {
  form: FormSchema;
  parts: Record<string, string>;
  scripts: Record<string, string>;
  texts: Record<string, string>;
  /** Where it is sent; settings are sent by the management app instead. */
  send?: { url: string; token: string; with: Record<string, string | number> };
  /** Start of every id. Only for a second form on the same page. */
  prefix?: string;
  /** Level of the headings in it: 2 when the page says nothing. */
  heading?: number;
  buttons?: FormButton[];
  place?: 'below' | 'above' | 'both';
}

/** "save", "stay" (and go on here), "another", "copy", "preview" or "cancel". Without an own text it has the usual one. */
export interface FormButton { is: string; text: string }

/** For the builder: with what is around the form on its page. */
export interface PreviewSettings extends FormSettings { title?: string; note?: string }

/** The same for a form that has a page of its own. */
export interface PageSettings extends FormSettings {
  send: NonNullable<FormSettings['send']>;
  /** Where Cancel goes. */
  cancel: string;
  /** Only when drafts are kept: where they are sent, and one that is there already. */
  draft?: { url: string; found?: FoundDraft };
  /** Where the page of the record comes from before it is saved. */
  preview?: string;
}

/** One question about a record, for the dialog on its page. */
export interface Question {
  /** Of the record. */
  title: string;
  path: string;
  /** What people have to know before they change it. */
  note: string;
  page: PageSettings;
  /** Texts: the link to the whole form, and what Escape says when something was typed. */
  more: string;
  unsaved: string;
}

/** After it was saved: what to say, and where to go when the record can't be seen any more. */
export interface Saved { text: string; url: string }

export interface FoundDraft {
  /** When it is from, in words. */
  text: string;
  /** Is it in the form already? */
  isOpen: boolean;
  isNew: boolean;
  /** The page with it, and without. */
  go: string;
  back: string;
}

/** What the server says to something that was sent. */
export interface Answer<Data = unknown> { data?: Data; errors?: Errors; version?: string; token?: string }

export type Errors = Record<string, string[]>;
