import { onScopeDispose, shallowRef } from 'vue';
import { onBeforeRouteLeave, onBeforeRouteUpdate } from 'vue-router';

/** The question the dialog asks now, as what it does with the answer. */
export const leaving = shallowRef<((mayGo: boolean) => void) | null>(null);

let isAllowed = false;
/** Whoever said "leave" is not asked again for another form on the same page. */
export const arrived = (): void => { isAllowed = false; };

function ask(): Promise<boolean> {
  return new Promise((resolve) => {
    leaving.value = (mayGo) => {
      leaving.value = null;
      isAllowed = mayGo;
      resolve(mayGo);
    };
  });
}

/** Asks before somebody goes away from what they have not saved. */
export function useUnsaved(isChanged: () => boolean): void {
  const guard = (): boolean | Promise<boolean> => isAllowed || !isChanged() || ask();
  const warn = (event: BeforeUnloadEvent): void => { if (isChanged()) event.preventDefault(); };

  onBeforeRouteLeave(guard);
  onBeforeRouteUpdate(guard);
  addEventListener('beforeunload', warn);
  onScopeDispose(() => removeEventListener('beforeunload', warn));
}
