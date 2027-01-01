// End-to-end test over HTTP: node tests/e2e.mjs [part,part ...] [site ...]
// Run tests/users.sh and tests/german.sh once before. Every part makes its own Apps, so the sites and most parts run at
// the same time, and it can run again and again.
import { readdirSync } from 'node:fs';
import { world } from './lib/world.mjs';

const parts = readdirSync(new URL('e2e/', import.meta.url)).map((file) => file.replace('.mjs', ''));
const wanted = process.argv.slice(2).flatMap((arg) => arg.split(','));
const sites = wanted.filter((arg) => arg.startsWith('jcck-'));
const chosen = wanted.filter((arg) => parts.includes(arg));
const unknown = wanted.filter((arg) => !sites.includes(arg) && !chosen.includes(arg));

if (unknown.length) {
  console.error(`There is no part ${unknown.join(', ')}. There are: ${parts.join(', ')}`);
  process.exit(2);
}

const jobs = (sites.length ? sites : ['jcck-j60', 'jcck-j62'])
  .flatMap((site) => (chosen.length ? chosen : parts).map((part) => ({ site, part, results: [] })));

// One installs plugins, and Joomla empties its caches meanwhile: other requests would see half a site.
// Another upgrades a whole site, and the scheduled task sends the mails of all Apps.
const alone = ['developer', 'upgrade', 'mails'];

const work = (batch) => Promise.all(batch.map(async (job, index) => {
  const started = Date.now();
  // A crash still shows the checks before it: the first failure is usually the reason.
  try {
    const { default: run } = await import(`./e2e/${job.part}.mjs`);
    await run(await world(job.site, job.results, `${job.part.slice(0, 2)}${index}`));
  } catch (error) {
    job.results.push({ name: 'the test ran to its end', ok: false, detail: error.stack.replace(/\s+/g, ' ').slice(0, 400) });
  }
  job.seconds = Math.round((Date.now() - started) / 1000);
}));

await work(jobs.filter((job) => !alone.includes(job.part)));
for (const part of alone) await work(jobs.filter((job) => job.part === part));

let failed = 0;

for (const { site, part, results, seconds } of jobs) {
  const bad = results.filter((result) => !result.ok);
  failed += bad.length;
  console.log(`${site} ${part}: ${results.length - bad.length} passed, ${bad.length} failed (${seconds} s)`);
  for (const { name, detail } of bad) console.log(`  FAILED ${name}\n         ${detail}`);
}

process.exit(failed ? 1 : 0);
