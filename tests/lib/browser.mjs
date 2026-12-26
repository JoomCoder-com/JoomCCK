// A small browser over HTTP: cookies, redirects, Joomla's login and the management API.
import { readFileSync } from 'node:fs';

/** The password of all test accounts, from the environment or from tests/.password, which is not in the repository. */
export const PASSWORD = process.env.JCCK_TEST_PASSWORD ?? readFileSync(new URL('../.password', import.meta.url), 'utf8').trim();

export class Browser {
  constructor(base) { this.base = base; this.jar = new Map(); this.tokens = {}; }

  async go(path, options = {}) {
    let url = path.startsWith('http') ? path : `${this.base}/${path.replace(/^\//, '')}`;
    let request = { ...options };

    for (let hop = 0; hop < 6; hop++) {
      const response = await fetch(url, {
        ...request,
        redirect: 'manual',
        headers: { ...request.headers, Cookie: [...this.jar].map(([k, v]) => `${k}=${v}`).join('; ') },
      });

      for (const cookie of response.headers.getSetCookie()) {
        const [, name, value] = cookie.match(/^([^=]+)=([^;]*)/);
        this.jar.set(name, value);
      }

      const next = response.headers.get('location');

      if (!next || response.status < 300 || response.status > 399) {
        const bytes = Buffer.from(await response.arrayBuffer());

        return { status: response.status, text: bytes.toString('utf8'), bytes, headers: response.headers, url };
      }

      url = new URL(next, url).href;
      request = {};
    }

    throw new Error(`Too many redirects: ${path}`);
  }

  post(path, fields) {
    return this.go(path, { method: 'POST', body: new URLSearchParams(fields) });
  }

  static token(html) {
    return html.match(/"csrf\.token":"([a-f0-9]{32})"/)?.[1] ?? html.match(/name="([a-f0-9]{32})" value="1"/)?.[1];
  }

  async login(name) {
    const page = await this.go('index.php?option=com_users&view=login');
    const answer = await this.post('index.php?option=com_users&task=user.login', {
      username: name, password: PASSWORD, [Browser.token(page.text)]: '1',
    });

    this.tokens = {};

    if (!/user\.logout|view=profile|Log out/i.test(answer.text)) throw new Error(`${name} could not log in`);

    return this;
  }

  async loginAdmin(name) {
    const page = await this.go('administrator/index.php');
    await this.post('administrator/index.php', {
      username: name, passwd: PASSWORD, option: 'com_login', task: 'login', return: 'aW5kZXgucGhw', [Browser.token(page.text)]: '1',
    });

    return this;
  }

  async readToken(lane) {
    const page = await this.go(`${lane}index.php${lane ? '?option=com_joomcck' : '?option=com_users&view=login'}`);
    const boot = page.text.match(/data-boot="([^"]*)"/)?.[1];

    return boot ? JSON.parse(decode(boot)).token : Browser.token(page.text);
  }

  /** Calls the management API of the website or, with lane = "administrator/", of the backend. */
  async api(action, data = {}, { lane = '', token } = {}) {
    // The token of a session stays the same, so it is read once per lane.
    if (token === undefined) {
      token = this.tokens[lane] ??= await this.readToken(lane);
    }

    const answer = await this.go(`${lane}index.php?option=com_joomcck&task=api.run&format=json`, {
      method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': token ?? '' }, body: JSON.stringify({ action, data }),
    });
    let body = {};
    try { body = JSON.parse(answer.text); } catch { /* an error page */ }

    return { status: answer.status, ...body, raw: answer.text };
  }
}

export const decode = (text) => text.replace(/&quot;/g, '"').replace(/&#0?39;/g, "'").replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&amp;/g, '&');
