import { test, afterEach } from 'node:test';
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { transform } from 'esbuild';

const source = await readFile(new URL('../../js/lib/multipart-upload.ts', import.meta.url), 'utf8');
const { code } = await transform(source, { loader: 'ts', format: 'esm' });
const { uploadMultipart } = await import(`data:text/javascript;base64,${Buffer.from(code).toString('base64')}`);
const originalFetch = globalThis.fetch;
const originalXhr = globalThis.XMLHttpRequest;
afterEach(() => { globalThis.fetch = originalFetch; globalThis.XMLHttpRequest = originalXhr; });
const partSize = 256 * 1024 ** 2;

function setup(size, { failPart = false, wrongHost = false, loseCompletion = false, abortOnPut = false } = {}) {
  const controller = new AbortController();
  const calls = [];
  const puts = [];
  const progress = [];
  let failed = false;
  let lost = false;
  globalThis.fetch = async (_, options) => {
    const body = JSON.parse(options.body);
    calls.push(body);
    if (body.action === 'start') return Response.json({ ticket: 'a'.repeat(64), key: 'fnrandom/file.bin', partSize });
    if (body.action === 'parts') {
      const parts = [];
      for (let part = body.firstPart; part < body.firstPart + 16 && part <= Math.ceil(size / partSize); part++) {
        parts.push({ part, url: `https://${wrongHost ? 'wrong.example' : 'storage.example'}/part-${part}` });
      }
      return Response.json({ parts });
    }
    if (body.action === 'complete') {
      if (loseCompletion && !lost) { lost = true; throw new Error('Lost response'); }
      return Response.json({ key: 'fnrandom/file.bin' });
    }
    return Response.json({ aborted: true });
  };
  globalThis.XMLHttpRequest = class {
    upload = {};
    open(method, url) { this.method = method; this.url = url; }
    send(blob) {
      puts.push({ method: this.method, url: this.url, size: blob.size });
      if (abortOnPut) { controller.abort(); return; }
      if (failPart && !failed) { failed = true; this.onerror(); return; }
      this.upload.onprogress({ loaded: blob.size });
      this.status = 200;
      this.onload();
    }
    abort() { this.onabort(); }
  };
  const file = { name: 'file.bin', type: '', size, slice: (start, end) => ({ size: end - start }) };
  const options = { endpoint: '/api/file', csrf: 'csrf', host: 'storage.example', signal: controller.signal, progress: loaded => progress.push(loaded) };
  return { file, options, calls, puts, progress };
}

test('uploads the full 100 GiB boundary as 400 bounded parts without allocating file contents', async () => {
  const state = setup(100 * 1024 ** 3);
  assert.equal(await uploadMultipart(state.file, state.options), 'https://files.interclip.app/fnrandom/file.bin');
  assert.equal(state.puts.length, 400);
  assert.ok(state.puts.every(part => part.size === partSize && part.method === 'PUT'));
  assert.equal(state.progress.at(-1), state.file.size);
  assert.equal(state.calls.filter(call => call.action === 'parts').length, 25);
});

test('refreshes a failed part signature and retries a lost completion response', async () => {
  const state = setup(partSize + 1, { failPart: true, loseCompletion: true });
  await uploadMultipart(state.file, state.options);
  assert.deepEqual(state.puts.map(part => part.size), [partSize, partSize, 1]);
  assert.equal(state.calls.filter(call => call.action === 'parts').length, 2);
  assert.equal(state.calls.filter(call => call.action === 'complete').length, 2);
});

test('rejects a foreign upload host before sending file data and cleans up', async () => {
  const state = setup(partSize, { wrongHost: true });
  await assert.rejects(uploadMultipart(state.file, state.options), /Invalid upload destination/);
  assert.equal(state.puts.length, 0);
  assert.equal(state.calls.at(-1).action, 'abort');
});

test('cancellation aborts the transfer and requests server-side cleanup', async () => {
  const state = setup(partSize, { abortOnPut: true });
  await assert.rejects(uploadMultipart(state.file, state.options), { name: 'AbortError' });
  assert.equal(state.calls.at(-1).action, 'abort');
  assert.ok(!state.calls.some(call => call.action === 'complete'));
});

test('rejects one byte above the account limit before requesting a grant', async () => {
  const state = setup(100 * 1024 ** 3 + 1);
  await assert.rejects(uploadMultipart(state.file, state.options), /100 GB/);
  assert.equal(state.calls.length, 0);
});
