import { rmSync, writeFileSync } from 'node:fs';
import type { AddressInfo } from 'node:net';
import { resolve } from 'node:path';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import { defineConfig, type Plugin } from 'vite';

const here = import.meta.dirname;
const ENTRIES = ['app', 'site', 'forms', 'vue'].map((name) => `js/com_joomcck.${name}.js`);

/** Fails the build when a chunk imports the entry: see src/main.ts for what that would do. */
function noEntryBackImports(): Plugin {
  return {
    name: 'joomcck-no-entry-back-imports',
    generateBundle(_options, bundle) {
      for (const chunk of Object.values(bundle)) {
        if (chunk.type === 'chunk' && [...chunk.imports, ...chunk.dynamicImports].some((file) => ENTRIES.includes(file))) {
          this.error(`${chunk.fileName} imports the entry file`);
        }
      }
    },
  };
}

/** While "npm run dev" runs, the file ".hot" tells the website where our scripts are: see Developer/DevServer.php. */
function hotFile(): Plugin {
  const file = resolve(here, '.hot');
  const remove = (): void => rmSync(file, { force: true });

  return {
    name: 'joomcck-hot-file',
    apply: 'serve',
    configureServer({ httpServer }) {
      httpServer?.once('listening', () => writeFileSync(file, `http://localhost:${(httpServer.address() as AddressInfo).port}/`));
      httpServer?.once('close', remove);
      process.once('exit', remove);
      for (const signal of ['SIGINT', 'SIGTERM', 'SIGHUP'] as const) process.once(signal, () => process.exit());
    },
  };
}

export default defineConfig({
  plugins: [vue(), tailwindcss(), noEntryBackImports(), hotFile()],
  server: { host: 'localhost', port: 5188 },
  // Chunks load each other by relative path, so the site can live in any folder.
  base: './',
  build: {
    outDir: resolve(here, '..'),
    emptyOutDir: false,
    // The update cleanup reads this list; see removeStaleChunks() in script.php.
    manifest: 'js/manifest.json',
    rollupOptions: {
      // The last two export what nothing here imports.
      preserveEntrySignatures: 'exports-only',
      input: {
        'com_joomcck.app': resolve(here, 'src/main.ts'),
        'com_joomcck.site': resolve(here, 'src/site.ts'),
        // Only to import from, by the names "@joomcck/forms" and "@joomcck/vue".
        'com_joomcck.forms': resolve(here, 'src/forms/entry.ts'),
        'com_joomcck.vue': resolve(here, 'src/forms/vue.ts'),
        app: resolve(here, 'src/app.css'),
        site: resolve(here, 'src/site.css'),
      },
      output: {
        entryFileNames: 'js/[name].js',
        chunkFileNames: 'js/[name]-[hash].js',
        assetFileNames: 'css/[name][extname]',
        // Vite's loader helper would land in the entry, and chunks would import the entry to get it.
        codeSplitting: { groups: [{ name: 'loader', test: /preload-helper|rolldown[\\/]runtime/ }] },
      },
    },
  },
});
