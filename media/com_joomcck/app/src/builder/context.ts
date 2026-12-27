import { inject, type InjectionKey, type Ref } from 'vue';
import type { Errors } from '../forms/types';
import type { Arrangement, Change, Kind, Part, Question } from './arrangement';

/** What every row of the builder can use. */
export interface Builder {
  form: Ref<Arrangement>;
  kinds: Record<string, Kind>;
  questions: Record<string, Question>;
  /** Counts every change that did not come from the settings of a part, so that these are drawn again. */
  turn: Ref<number>;
  chosen: Ref<string>;
  dragged: Ref<string>;
  errors: Ref<Errors>;
  holds: (part: Part) => Kind['holds'];
  nameOf: (part: Part) => string;
  choose: (key: string) => void;
  canMove: (key: string, way: -1 | 1) => boolean;
  move: (key: string, way: -1 | 1) => void;
  remove: (key: string) => void;
  addPage: (key: string) => void;
  change: (key: string, change: Change | Pick<Part, 'props' | 'when'>) => void;
  start: (event: PointerEvent, key: string) => void;
}

export const BUILDER: InjectionKey<Builder> = Symbol('jcck-builder');

export function useBuilder(): Builder {
  const builder = inject(BUILDER);
  if (!builder) throw new Error('This is a part of the form builder.');
  return builder;
}
