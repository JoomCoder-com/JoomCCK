// Sends a file in parts. Everything is checked again on the server: the checks in the browser only save time.
export interface Target { url: string; send: Record<string, number>; part: number }

interface Answer { data?: { id: number; received: number; done: boolean; name: string }; error?: string }

/** Refused by the server, with a text for the person. Any other failure is worth another try. */
export class Refused extends Error {}

const PAUSES = [1500, 4000, 8000];

/** @returns The number of the file on the server */
export async function upload(file: File, target: Target, token: () => string, signal: AbortSignal, progress: (share: number) => void): Promise<number> {
  let [id, offset, tries] = [0, 0, 0];

  for (;;) {
    try {
      const answer = await sendPart(file, target, token(), id, offset, signal, (done) => progress(done / file.size));
      if (answer.done) return answer.id;
      // The server says how much it has, so a part that got lost is sent again.
      if (id > 0 && answer.received <= offset && ++tries > PAUSES.length) throw new Error('stuck');
      [id, offset] = [answer.id, answer.received];
    } catch (reason) {
      if (reason instanceof Refused || signal.aborted || tries >= PAUSES.length) throw reason;
      await new Promise((resolve) => { setTimeout(resolve, PAUSES[tries]); });
      tries += 1;
    }
  }
}

function sendPart(file: File, target: Target, token: string, id: number, offset: number, signal: AbortSignal, progress: (done: number) => void): Promise<NonNullable<Answer['data']>> {
  return new Promise((resolve, reject) => {
    if (signal.aborted) {
      reject(new Error('removed'));
      return;
    }

    const data = new FormData();
    const request = new XMLHttpRequest();
    for (const [name, value] of Object.entries({ ...target.send, file_id: id, name: file.name, size: file.size, offset })) data.append(name, String(value));
    data.append('part', file.slice(offset, offset + target.part), 'part');

    signal.addEventListener('abort', () => request.abort(), { once: true });
    request.open('POST', target.url);
    request.setRequestHeader('X-CSRF-Token', token);
    request.upload.onprogress = (event) => progress(Math.min(file.size, offset + event.loaded));
    request.onerror = request.onabort = () => reject(new Error('network'));
    request.onload = () => {
      let answer: Answer = {};
      try { answer = JSON.parse(request.responseText) as Answer; } catch { /* Not from us: handled below. */ }

      if (request.status === 200 && answer.data) resolve(answer.data);
      else if (request.status >= 500 || !answer.error) reject(new Error(String(request.status)));
      else reject(new Refused(answer.error));
    };
    request.send(data);
  });
}
