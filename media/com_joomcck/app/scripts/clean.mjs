// Old hashed chunks would pile up next to the new ones, so each build starts with an empty js folder.
// Not while "npm run dev" runs: the website would mix both.
import { existsSync, readFileSync, rmSync } from 'node:fs';
import { resolve } from 'node:path';

const hot = resolve(import.meta.dirname, '../.hot');

if (existsSync(hot)) {
  if (await fetch(readFileSync(hot, 'utf8') + '@vite/client').then(() => true, () => false)) {
    console.error('Stop "npm run dev" first.');
    process.exit(1);
  }

  // It was stopped the hard way.
  rmSync(hot);
}

rmSync(resolve(import.meta.dirname, '../../js'), { recursive: true, force: true });
