const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const src = fs.readFileSync(require.resolve('../bga-hacknslash/hacknslash.js'), 'utf8');

function checkLayout(instance, globalApi, fallback, expected) {
  let client;
  const mounted = [];
  const area = name => ({
    insertAdjacentHTML(where, html) {
      assert.equal(where, 'beforeend');
      assert.match(html, /id="hns_board"/);
      mounted.push(name);
    }
  });
  vm.runInNewContext(src, {
    define: (_, factory) => { client = factory({}, (_, parent, proto) => proto); },
    ebg: {core: {}}, _: text => text, $: id => id,
    document: {getElementById: id => id === 'game_play_area' && fallback ? area('DOM') : null},
    bga: globalApi(area)
  });
  client.bga = instance(area);
  client.gamedatas = {};
  client.connect = () => {};
  client.buildPageLayout();
  assert.deepEqual(mounted, [expected]);
}

const absent = () => undefined;
const modern = area => ({gameArea: {getElement: () => area('API')}});
const legacy = area => ({gameArea: () => ({getElement: () => area('legacy')})});
checkLayout(absent, absent, true, 'DOM');
checkLayout(absent, legacy, true, 'legacy');
checkLayout(absent, modern, true, 'API');
checkLayout(modern, absent, false, 'API');
checkLayout(modern, legacy, true, 'API');
checkLayout(absent, () => ({gameArea: () => null}), true, 'DOM');
