const fs = require('fs');
const assert = require('assert');
const { JSDOM } = require('jsdom');
const source = fs.readFileSync('public/assets/js/geocoding-history.js', 'utf8');
const form = id => `<form class="geo-address-form" method="post" action="/?page=admin&amp;tab=geocoding"><input name="_token" value="csrf"><input name="action" value="geocoding_address"><input name="id" value="${id}"><button type="submit">Lihat alamat</button><p class="geo-address-status"></p><div class="geo-history-result" hidden><span class="geo-address-text"></span><p translate="no">Google Maps</p></div></form>`;
const tick = () => new Promise(resolve => setTimeout(resolve, 0));

async function test() {
  const dom = new JSDOM(form(1) + form(2), { url: 'https://saimed.test/', runScripts: 'outside-only' });
  const w = dom.window, forms = w.document.querySelectorAll('form');
  for (const element of forms) Object.defineProperty(element, 'action', { value: element.querySelector('[name=action]') });
  const calls = [];
  let failure = false;
  w.fetch = async (url, options) => {
    calls.push({ url, options });
    return failure ? { ok: false, json: async () => ({ ok: false, message: 'Alamat tidak tersedia.' }) }
      : { ok: true, json: async () => ({ ok: true, address: '<b>Alamat Uji</b>' }) };
  };
  w.eval(source);
  forms[0].dispatchEvent(new w.Event('submit', { cancelable: true, bubbles: true }));
  await tick();
  assert.strictEqual(calls[0].url, '/?page=admin&tab=geocoding');
  assert.strictEqual(calls[0].options.body.get('_token'), 'csrf');
  assert.strictEqual(calls[0].options.body.get('action'), 'geocoding_address');
  assert.strictEqual(calls[0].options.body.get('id'), '1');
  assert.strictEqual(calls[0].options.cache, 'no-store');
  assert.strictEqual(forms[0].querySelector('.geo-history-result').hidden, false);
  assert.strictEqual(forms[0].querySelector('.geo-address-text').textContent, '<b>Alamat Uji</b>');
  assert.strictEqual(forms[0].querySelector('.geo-address-text').children.length, 0);
  assert.strictEqual(forms[1].querySelector('.geo-history-result').hidden, true);
  failure = true;
  forms[0].dispatchEvent(new w.Event('submit', { cancelable: true, bubbles: true }));
  await tick();
  assert.strictEqual(forms[0].querySelector('.geo-history-result').hidden, true);
  assert.strictEqual(forms[0].querySelector('.geo-address-text').textContent, '');
  assert.match(forms[0].querySelector('.geo-address-status').textContent, /tidak tersedia/);
  assert.strictEqual(forms[0].querySelector('button').disabled, false);
  dom.window.close();
  console.log('Tes alamat sementara di riwayat berhasil (jsdom).');
}
test().catch(e => { console.error(e); process.exitCode = 1; });
