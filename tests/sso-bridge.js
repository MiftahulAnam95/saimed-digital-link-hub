const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const source = fs.readFileSync('public/assets/js/sso-bridge.js', 'utf8');
async function run(responses) {
  const calls = [], redirects = [], statusMessages = [], status = { textContent: 'Memeriksa sesi SSO...' };
  const root = { dataset: { tokenUrl: 'https://sso.test/api/send-jwt.php', tokenField: 'jwt_token', startUrl: '/auth/sso/start', acceptUrl: '/auth/sso', adminUrl: '/?page=admin' } };
  const document = { getElementById: id => id === 'sso-bridge' ? root : id === 'sso-status' ? status : null, querySelector: () => ({ content: 'csrf-value' }) };
  const fetch = async (...args) => { calls.push(args); statusMessages.push(status.textContent); const next = responses.shift(); if (next instanceof Error) throw next; return next; };
  vm.runInNewContext(source, { document, fetch, window: { location: { replace: url => redirects.push(url) } } });
  await new Promise(resolve => setImmediate(resolve));
  return { calls, redirects, status, statusMessages };
}
function response(status, data = {}) { return { status, ok: status >= 200 && status < 300, json: async () => data }; }
(async () => {
  let result = await run([response(200, { status: 'success', data: { jwt_token: 'test.secret.token' } }), response(200)]);
  assert.equal(result.calls[0][1].credentials, 'include');
  assert.equal(result.calls[1][0], '/auth/sso');
  assert.equal(result.calls[1][1].headers['X-CSRF-TOKEN'], 'csrf-value');
  assert.deepEqual(JSON.parse(result.calls[1][1].body), { token: 'test.secret.token' });
  assert.deepEqual(result.redirects, ['/?page=admin']);
  assert.ok(result.redirects.every(url => !url.includes('test.secret.token')));
  result = await run([response(400, { status: 'error', message: 'Cookie jwt_token_test tidak ditemukan' }), response(200, { status: 'ok', redirect: 'https://sso.test/?url=encrypted' })]);
  assert.equal(result.calls[1][0], '/auth/sso/start');
  assert.equal(result.statusMessages[1], '');
  assert.equal(result.calls[1][1].headers['X-CSRF-TOKEN'], 'csrf-value');
  assert.deepEqual(result.redirects, ['https://sso.test/?url=encrypted']);
  result = await run([response(401), response(503)]);
  assert.match(result.status.textContent, /Tidak dapat menyiapkan/);
  assert.match(result.status.textContent, /muat ulang halaman/);
  assert.deepEqual(result.redirects, []);
  result = await run([response(403, { status: 'error', message: 'Origin tidak diizinkan' })]);
  assert.match(result.status.textContent, /Origin/);
  assert.deepEqual(result.redirects, []);
  result = await run([response(200, { status: 'success', data: {} })]);
  assert.match(result.status.textContent, /GET_JWT_NAME/);
  assert.deepEqual(result.redirects, []);
  result = await run([response(200, { status: 'success', data: { jwt_token: 'test' } }), response(403, { status: 'forbidden' })]);
  assert.match(result.status.textContent, /Super Admin/);
  assert.deepEqual(result.redirects, []);
  result = await run([response(200, { data: { jwt_token: 'test' } }), response(403, { status: 'denied', redirect: 'https://sso.test/error/403.php' })]);
  assert.deepEqual(result.redirects, ['https://sso.test/error/403.php']);
  result = await run([response(200, { data: { jwt_token: 'test' } }), response(403, { status: 'blocked' })]);
  assert.match(result.status.textContent, /diblokir/);
  assert.deepEqual(result.redirects, []);
  result = await run([response(200, { data: { jwt_token: 'test' } }), response(401, { status: 'invalid' })]);
  assert.match(result.status.textContent, /tidak valid/);
  assert.deepEqual(result.redirects, []);
  result = await run([new Error('CORS')]);
  assert.match(result.status.textContent, /CORS/);
  assert.deepEqual(result.redirects, []);
  console.log('Tes bridge SSO berhasil.');
})().catch(error => { console.error(error); process.exitCode = 1; });
