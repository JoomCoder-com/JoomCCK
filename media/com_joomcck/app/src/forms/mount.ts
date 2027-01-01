import { run } from './run';

for (const element of document.querySelectorAll<HTMLFormElement>('form[data-jcck-form]')) run(element);
