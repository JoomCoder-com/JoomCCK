// Small real files for the tests, made here so that nothing has to be downloaded.
import { rmdirSync, rmSync } from 'node:fs';
import { dirname } from 'node:path';
import { crc32, deflateSync } from 'node:zlib';

const number = (value, size = 4) => { const bytes = Buffer.alloc(size); bytes.writeUIntBE(value, 0, size); return bytes; };

/** A picture with a different colour in every corner. With noise it does not get small, for uploads in parts. */
export function png(width, height, noise = false) {
  const chunk = (name, data) => { const body = Buffer.concat([Buffer.from(name), data]); return Buffer.concat([number(data.length), body, number(crc32(body))]); };
  const lines = Buffer.alloc(height * (width * 3 + 1));

  for (let y = 0, at = 0; y < height; y++) {
    at += 1;
    for (let x = 0; x < width; x++) for (const value of [x < width / 2 ? 220 : 20, y < height / 2 ? 200 : 40, 90]) lines[at++] = noise ? Math.floor(Math.random() * 256) : value;
  }

  return Buffer.concat([Buffer.from('89504e470d0a1a0a', 'hex'), chunk('IHDR', Buffer.concat([number(width), number(height), Buffer.from([8, 2, 0, 0, 0])])), chunk('IDAT', deflateSync(lines, { level: noise ? 0 : 6 })), chunk('IEND', Buffer.alloc(0))]);
}

const PHOTO = Buffer.from('/9j/4AAQSkZJRgABAQEAYABgAAD//gA7Q1JFQVRPUjogZ2QtanBlZyB2MS4wICh1c2luZyBJSkcgSlBFRyB2ODApLCBxdWFsaXR5ID0gNzAK/9sAQwAKBwcIBwYKCAgICwoKCw4YEA4NDQ4dFRYRGCMfJSQiHyIhJis3LyYpNCkhIjBBMTQ5Oz4+PiUuRElDPEg3PT47/9sAQwEKCwsODQ4cEBAcOygiKDs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7Ozs7/8AAEQgAHgA8AwEiAAIRAQMRAf/EAB8AAAEFAQEBAQEBAAAAAAAAAAABAgMEBQYHCAkKC//EALUQAAIBAwMCBAMFBQQEAAABfQECAwAEEQUSITFBBhNRYQcicRQygZGhCCNCscEVUtHwJDNicoIJChYXGBkaJSYnKCkqNDU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6g4SFhoeIiYqSk5SVlpeYmZqio6Slpqeoqaqys7S1tre4ubrCw8TFxsfIycrS09TV1tfY2drh4uPk5ebn6Onq8fLz9PX29/j5+v/EAB8BAAMBAQEBAQEBAQEAAAAAAAABAgMEBQYHCAkKC//EALURAAIBAgQEAwQHBQQEAAECdwABAgMRBAUhMQYSQVEHYXETIjKBCBRCkaGxwQkjM1LwFWJy0QoWJDThJfEXGBkaJicoKSo1Njc4OTpDREVGR0hJSlNUVVZXWFlaY2RlZmdoaWpzdHV2d3h5eoKDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uLj5OXm5+jp6vLz9PX29/j5+v/aAAwDAQACEQMRAD8A5WiiivnT9mCq2o/8eMn4fzFWaraj/wAeMn4fzFejlX/Iwof44/8ApSODM/8Aca3+CX5Mw6KKK/dz8XCiiigDpaKKK/nc/dwqtqP/AB4yfh/MVZqtqP8Ax4yfh/MV6OVf8jCh/jj/AOlI4Mz/ANxrf4JfkzDooor93PxcKKKKAP/Z', 'base64');

/** 60 by 30 pixels, with the note of a phone that was held upright: people see 30 by 60. */
export const photo = (turned = true) => {
  if (!turned) return PHOTO;
  const note = Buffer.concat([Buffer.from('Exif\0\0MM\0*'), number(8), number(1, 2), number(0x0112, 2), number(3, 2), number(1), number(6, 2), number(0, 2), number(0)]);
  return Buffer.concat([PHOTO.subarray(0, 2), Buffer.from([0xff, 0xe1]), number(note.length + 2, 2), note, PHOTO.subarray(2)]);
};

/** Two frames of one pixel. */
export const animation = () => {
  const frame = '21f904000a000000' + '2c0000000001000100000202440100';
  return Buffer.from('474946383961' + '01000100' + '800000' + 'ff0000' + '0000ff' + '21ff0b4e45545343415045322e300301000000' + frame + frame + '3b', 'hex');
};

/** Sound without sound, with a title and an artist in it. */
export const sound = (title, artist) => {
  const part = (id, text) => { const data = Buffer.concat([Buffer.from([3]), Buffer.from(text)]); return Buffer.concat([Buffer.from(id), number(data.length), Buffer.from([0, 0]), data]); };
  const tags = Buffer.concat([part('TIT2', title), part('TPE1', artist)]);
  const size = Buffer.from([21, 14, 7, 0].map((bits) => (tags.length >> bits) & 127));
  const frame = Buffer.concat([Buffer.from('fffb9064', 'hex'), Buffer.alloc(413)]);

  return Buffer.concat([Buffer.from('ID3'), Buffer.from([3, 0, 0]), size, tags, ...Array(20).fill(frame)]);
};

export const film = () => Buffer.concat([number(24), Buffer.from('ftypisom'), number(512), Buffer.from('isommp41'), number(8), Buffer.from('free'), number(16), Buffer.from('mdat'), Buffer.alloc(8)]);
export const pdf = (text = 'Plan') => Buffer.from(`%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[]/Count 0>>endobj\n% ${text}\ntrailer<</Root 1 0 R>>\n%%EOF\n`);

/** Width and height of a WebP picture. */
export function sizeOf(bytes) {
  const kind = bytes.toString('latin1', 12, 16);
  if (kind === 'VP8 ') return [bytes.readUInt16LE(26) & 0x3fff, bytes.readUInt16LE(28) & 0x3fff];
  if (kind === 'VP8L') { const bits = bytes.readUInt32LE(21); return [(bits & 0x3fff) + 1, ((bits >> 14) & 0x3fff) + 1]; }
  return kind === 'VP8X' ? [bytes.readUIntLE(24, 3) + 1, bytes.readUIntLE(27, 3) + 1] : [];
}

/** Removes what a test put into the template of a site, and the folders above it as far as they are empty. */
export function removeOverride(path) {
  rmSync(path, { recursive: true, force: true });
  for (let folder = dirname(path); /com_joomcck/.test(folder); folder = dirname(folder)) try { rmdirSync(folder); } catch { return; }
}
