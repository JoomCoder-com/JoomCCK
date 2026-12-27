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
  rules?: Rule[];
  options?: Option[];
  multiple?: true;
  props?: Record<string, unknown>;
  inputs?: Record<string, InputSchema>;
}

export interface BlockSchema {
  is: string;
  path?: string;
  props?: Record<string, unknown>;
  when?: Condition;
  blocks?: BlockSchema[];
}

/** Where a form is sent, with what, and all texts. */
export interface FormSettings {
  form: { blocks: BlockSchema[]; inputs: Record<string, InputSchema>; values: Record<string, unknown> };
  send: { url: string; token: string; with: Record<string, string | number> };
  cancel: string;
  parts: Record<string, string>;
  scripts: Record<string, string>;
  texts: Record<string, string>;
}

export type Errors = Record<string, string[]>;
