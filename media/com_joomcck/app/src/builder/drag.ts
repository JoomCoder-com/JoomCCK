// Moving a part with a mouse, a finger or a pen. It stays where it is until it is dropped; a line shows where that would be.
import { onScopeDispose, ref, shallowRef } from 'vue';
import type { Place } from './arrangement';

/** "y" is in the page; the rest is where the line is drawn, from the corner of the list. */
interface Target { place: Place; y: number; top: number; left: number; width: number }

export interface Dragging {
  /** The places where this part can go, from top to bottom. */
  places: (key: string) => Place[];
  /** Where it is now: a drop there changes nothing. */
  current: (key: string) => Place;
  drop: (key: string, place: Place) => void;
  cancelled: (key: string) => void;
  /** The element all rows are in. */
  list: () => HTMLElement | null;
}

export function useDrag({ places, current, drop, cancelled, list }: Dragging) {
  const dragged = ref('');
  const target = shallowRef<Target | null>(null);
  let pointer = -1;
  let handle: HTMLElement | null = null;
  let y = 0;
  let targets: Target[] = [];
  let frame = 0;
  let before = 0;

  const row = (key: string): HTMLElement | null => list()?.querySelector(`[data-part="${CSS.escape(key)}"]`) ?? null;
  const box = (key: string): HTMLElement | null => (key === '' ? list() : list()?.querySelector(`[data-inside="${CSS.escape(key)}"]`)) ?? null;

  /** From the layout, in lines of the whole page: the pointer is mostly not over what it is meant for. */
  function measure(): void {
    const mine = row(dragged.value);
    const corner = list()?.getBoundingClientRect() ?? new DOMRect();

    targets = places(dragged.value).flatMap((place): Target[] => {
      const inside = box(place.parent);
      if (!inside) return [];
      const rows = [...inside.children].filter((element) => element instanceof HTMLElement && element.dataset.part !== undefined && element !== mine);
      const { top, bottom, left, width } = inside.getBoundingClientRect();
      const next = rows[place.index]?.getBoundingClientRect();
      const last = rows[place.index - 1]?.getBoundingClientRect();
      const line = next && last ? (last.bottom + next.top) / 2 : next ? next.top - 4 : last ? last.bottom + 4 : (top + bottom) / 2;

      return [{ place, y: line + scrollY, top: line - corner.top, left: left - corner.left, width }];
    });
  }

  function aim(): void {
    const at = y + scrollY;
    let best: Target | null = null;
    for (const one of targets) if (!best || Math.abs(one.y - at) < Math.abs(best.y - at)) best = one;

    const now = current(dragged.value);
    target.value = best && !(best.place.parent === now.parent && best.place.index === now.index) ? best : null;
  }

  /** Near an edge the page goes on by itself, faster the closer it gets. */
  function scroll(time: number): void {
    const edge = Math.min(120, innerHeight / 4);
    const depth = y < edge ? (y - edge) / edge : y > innerHeight - edge ? (y - innerHeight + edge) / edge : 0;

    if (depth !== 0 && before) {
      scrollBy({ top: Math.max(-1.5, Math.min(1.5, depth)) * (time - before) * 0.9, behavior: 'instant' });
      aim();
    }

    before = time;
    frame = requestAnimationFrame(scroll);
  }

  function start(event: PointerEvent, key: string): void {
    if (event.button !== 0 || pointer !== -1) return;

    event.preventDefault();
    pointer = event.pointerId;
    handle = event.currentTarget as HTMLElement;
    handle.setPointerCapture(pointer);
    handle.focus({ preventScroll: true });
    dragged.value = key;
    y = event.clientY;
    measure();
    document.documentElement.classList.add('jcck-dragging');
    frame = requestAnimationFrame(scroll);
    addEventListener('keydown', escape, true);
  }

  function move(event: PointerEvent): void {
    if (event.pointerId !== pointer) return;
    y = event.clientY;
    aim();
  }

  function end(event: PointerEvent): void {
    if (event.pointerId !== pointer) return;
    const [key, place] = [dragged.value, target.value?.place];
    stop();
    if (place && event.type === 'pointerup') drop(key, place);
  }

  function escape(event: KeyboardEvent): void {
    if (event.key !== 'Escape') return;
    event.preventDefault();
    event.stopPropagation();
    const key = dragged.value;
    stop();
    cancelled(key);
  }

  function stop(): void {
    if (pointer === -1) return;
    const [id, element] = [pointer, handle];
    pointer = -1;
    handle = null;
    before = 0;
    dragged.value = '';
    target.value = null;
    cancelAnimationFrame(frame);
    removeEventListener('keydown', escape, true);
    document.documentElement.classList.remove('jcck-dragging');
    if (element?.hasPointerCapture(id)) element.releasePointerCapture(id);
  }
  onScopeDispose(stop);

  return { dragged, target, start, move, end };
}
