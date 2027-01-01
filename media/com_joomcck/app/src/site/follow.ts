// Following something without loading the page again.
import { say } from './page';
import { press } from './press';

document.addEventListener('submit', async (event) => {
  const form = (event.target as Element).closest<HTMLFormElement>('form[data-jcck-follow]');
  if (!form || event.defaultPrevented) return;
  event.preventDefault();

  const done = await press<{ isOn: boolean; text: string }>(form, form.dataset.jcckFollow!);
  const button = form.querySelector<HTMLButtonElement>('button[data-jcck-other]');
  if (!done || !button) return;

  // From now on it does the opposite, and says so.
  [button.textContent, button.dataset.jcckOther] = [button.dataset.jcckOther!, button.textContent ?? ''];
  form.querySelector<HTMLInputElement>('input[name="on"]')!.value = done.isOn ? '0' : '1';
  say(done.text);
});
