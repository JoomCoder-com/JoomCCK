import { resolve } from 'node:path';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import { defineConfig, type Plugin } from 'vite';

const here = import.meta.dirname;
const ENTRIES = ['js/com_joomcck.app.js', 'js/com_joomcck.site.js'];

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

export default defineConfig({
  plugins: [vue(), tailwindcss(), noEntryBackImports()],
  // Chunks load each other by relative path, so the site can live in any folder.
  base: './',
  build: {
    outDir: resolve(here, '..'),
    emptyOutDir: false,
    // The update cleanup reads this list; see removeStaleChunks() in script.php.
    manifest: 'js/manifest.json',
    rollupOptions: {
      input: {
        'com_joomcck.app': resolve(here, 'src/main.ts'),
        'com_joomcck.site': resolve(here, 'src/site.ts'),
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
