// A form that is only a button: it does something at once, and the page stays.
import { say } from './page';

/** Sends it. Nothing comes back when it was refused: then people read why, or the page loads without this script. */
export async function press<Data>(form: HTMLFormElement, url: string): Promise<Data | null> {
  if (form.ariaBusy === 'true') return null;
  form.ariaBusy = 'true';
  const { post } = await import('../forms/send');
  const body = new URLSearchParams([...new FormData(form)].map(([name, value]) => [name, String(value)]));
  const answer = await post<Data>({ url, token: '', with: {} }, url, body);
  form.ariaBusy = null;

  if (answer.data !== undefined) return answer.data;
  if (answer.errors) say(Object.values(answer.errors).flat().join(' '));
  // The browser says best why the website can't be reached.
  else form.submit();
  return null;
}
