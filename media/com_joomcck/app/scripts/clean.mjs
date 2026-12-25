// Old hashed chunks would pile up next to the new ones, so each build starts with an empty js folder.
import { rmSync } from 'node:fs';
import { resolve } from 'node:path';

rmSync(resolve(import.meta.dirname, '../../js'), { recursive: true, force: true });
