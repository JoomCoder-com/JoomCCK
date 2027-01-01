import { ref, type Ref } from 'vue';
import { call } from './api';
import { useLoad } from './load';

/** Rows of one kind from all Apps: looking for some, a page at a time, and doing something with the chosen ones. */
export const PAGE = 50;

export function useRows<Row extends { id: number }, More = unknown>(kind: string, more: () => Record<string, unknown> = () => ({})) {
  const search = ref('');
  const start = ref(0);
  const chosen = ref(new Set<number>()) as Ref<Set<number>>;
  const asking = ref(false);
  const busy = ref(false);
  const problem = ref('');
  const { data, error, reload } = useLoad(() => call<{ total: number; items: Row[] } & More>(`${kind}.list`, { search: search.value, start: start.value, ...more() }));

  async function load(from: number): Promise<void> {
    start.value = Math.max(0, from);
    chosen.value.clear();
    asking.value = false;
    await reload();
    // Ticked while the new rows were on their way: only what is still there counts.
    for (const id of chosen.value) if (!data.value?.items.some((row) => row.id === id)) chosen.value.delete(id);
    // The last ones of the last page are gone.
    if (data.value && !data.value.items.length && start.value > 0) await load(start.value - PAGE);
  }

  function choose(id: number, on: boolean): void {
    if (on) chosen.value.add(id);
    else chosen.value.delete(id);
    asking.value = false;
  }

  /** Does something with the chosen rows, then shows what is there now. */
  async function act(what: string, values: Record<string, unknown> = {}): Promise<void> {
    busy.value = true;
    problem.value = '';

    try {
      await call(`${kind}.${what}`, { ids: [...chosen.value], ...values });
      await load(start.value);
    } catch (reason) {
      problem.value = (reason as Error).message;
    } finally {
      busy.value = false;
    }
  }

  return { search, start, chosen, asking, busy, problem, data, error, load, choose, act };
}
