import { ref, type Ref } from 'vue';

/** Loads something, and remembers whether that is still running or failed. */
export function useLoad<T>(load: () => Promise<T>): { data: Ref<T | null>; error: Ref<string>; reload: () => Promise<void> } {
  const data = ref(null) as Ref<T | null>;
  const error = ref('');
  let latest = 0;

  const reload = async (): Promise<void> => {
    const mine = ++latest;

    try {
      const result = await load();

      // A slow old answer must not replace a newer one.
      if (mine === latest) {
        data.value = result;
        error.value = '';
      }
    } catch (reason) {
      if (mine === latest) error.value = (reason as Error).message;
    }
  };

  void reload();

  return { data, error, reload };
}
