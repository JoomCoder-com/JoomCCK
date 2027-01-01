// Takes the mails of a test site, so that none of them leaves this computer.
import { readFileSync } from 'node:fs';
import { createServer } from 'node:net';
import { folderOf, joomla } from './cli.mjs';

const words = (text) => text.replace(/\?=\s+=\?/g, '?==?').replace(/=\?utf-8\?([bq])\?(.*?)\?=/gi, (_all, kind, code) => (kind.toLowerCase() === 'b'
  ? Buffer.from(code, 'base64')
  : Buffer.from(code.replaceAll('_', ' ').replace(/=([0-9a-f]{2})/gi, (_one, hex) => String.fromCharCode(Number.parseInt(hex, 16))), 'latin1')).toString('utf8'));

function read(to, raw) {
  const [head, ...rest] = raw.split('\r\n\r\n');
  const lines = head.replace(/\r\n[ \t]+/g, ' ').split('\r\n');
  const get = (name) => lines.find((line) => line.toLowerCase().startsWith(`${name}:`))?.slice(name.length + 1).trim() ?? '';
  const body = rest.join('\r\n\r\n');
  const kind = get('content-transfer-encoding').toLowerCase();
  const text = kind === 'base64' ? Buffer.from(body, 'base64').toString('utf8')
    : kind === 'quoted-printable' ? Buffer.from(body.replace(/=\r\n/g, '').replace(/=([0-9A-F]{2})/g, (_all, hex) => String.fromCharCode(Number.parseInt(hex, 16))), 'latin1').toString('utf8') : body;
  return { to, subject: words(get('subject')), text: text.replaceAll('\r\n', '\n').trim(), head };
}

/** Site => the last one that waits for its mails: every site sends to one place, so two parts of a test take turns. */
const turns = new Map();

/** Runs some work while the site sends its mails here. "mails" has what came, newest last. */
export function withMail(site, work) {
  return inTurn(site, () => take(site, work));
}

/** Runs some work while nobody takes the mails of the site, so that none can be sent. */
export function withoutMail(site, work) {
  return inTurn(site, work);
}

function inTurn(site, work) {
  const mine = (turns.get(site) ?? Promise.resolve()).then(work);
  turns.set(site, mine.catch(() => {}));
  return mine;
}

async function take(site, work) {
  const mails = [];
  const server = createServer((socket) => {
    let to = [];
    let data = null;
    let rest = '';
    socket.setEncoding('latin1');
    socket.on('error', () => {});
    socket.on('data', (part) => {
      rest += part;
      for (let end = rest.indexOf('\r\n'); end >= 0; end = rest.indexOf('\r\n')) {
        const line = rest.slice(0, end);
        rest = rest.slice(end + 2);
        if (data !== null) {
          if (line !== '.') { data.push(line.replace(/^\.\./, '.')); continue; }
          mails.push(read(to, Buffer.from(data.join('\r\n'), 'latin1').toString('utf8')));
          [data, to] = [null, []];
          socket.write('250 taken\r\n');
        } else if (/^RCPT TO:/i.test(line)) {
          to.push(line.match(/<(.*?)>/)?.[1] ?? '');
          socket.write('250 fine\r\n');
        } else if (/^DATA/i.test(line)) {
          data = [];
          socket.write('354 go on\r\n');
        } else if (/^QUIT/i.test(line)) socket.end('221 bye\r\n');
        else socket.write('250 fine\r\n');
      }
    });
    socket.write('220 test\r\n');
  });
  const port = await ready(site);
  await new Promise((done, fail) => { server.once('error', fail).listen(port, '127.0.0.1', done); });

  try {
    return await work(mails);
  } finally {
    await new Promise((done) => { server.close(done); });
  }
}

/** A test site always sends to a port of this computer, where only this file listens. It is set once, and stays. */
async function ready(site) {
  const port = 2500 + Number(site.replace(/\D/g, ''));
  const file = `${folderOf(site)}/configuration.php`;
  const isSet = () => { const text = readFileSync(file, 'utf8'); return text.includes("$mailer = 'smtp'") && new RegExp(`\\$smtpport = '?${port}\\b`).test(text); };

  if (!isSet()) {
    const set = await joomla(site, ['config:set', 'mailer=smtp', 'smtphost=127.0.0.1', `smtpport=${port}`, 'smtpauth=false', 'smtpsecure=none', 'mailonline=true']);
    if (!isSet()) throw new Error(`The site does not take the mail settings: ${set.text}`);
    // PHP keeps files in its memory for two seconds.
    await new Promise((done) => { setTimeout(done, 2500); });
  }

  return port;
}
