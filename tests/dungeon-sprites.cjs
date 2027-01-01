const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const root = path.join(__dirname, '../bga-hacknslash');
const nodes = [];
let client;
const dojo = {
  empty() { nodes.length = 0; },
  style() {},
  place(html) { nodes.push(html); }
};
const context = {
  define: (_, factory) => { client = factory(dojo, (_, parent, proto) => proto); },
  ebg: {core: {}}, $: id => id
};
vm.runInNewContext(fs.readFileSync(path.join(root, 'hacknslash.js'), 'utf8'), context);
client.format_block = (name, data) => context[name].replace(/\$\{(\w+)\}/g, (_, key) => data[key]);
client.connect = client.updateAllEntityStackOrders = () => {};

for (const level of [1, 3, 4, 8]) {
  const size = level <= 3 ? 5 : 7;
  const theme = level <= 3 ? 'ruins' : 'depths';
  const tiles = [];
  for (let y = 0; y <= size + 1; y++) {
    for (let x = 0; x <= size + 1; x++) {
      let type = x && y && x <= size && y <= size ? 'floor' : 'wall';
      if (y === 0 && x === (level === 1 ? size : 1)) type = 'exit';
      if (y === size + 1 && x === size - 1) type = 'entry';
      tiles.push({id: tiles.length, x: String(x), y: String(y), type});
    }
  }
  client.gamedatas = {level: String(level)};
  client.renderBoard(tiles, {});
  const cells = nodes.filter(html => html.includes('data-tile-id='));
  assert.equal(cells.length, tiles.length);
  for (const cell of cells) {
    assert.match(cell, /<img class="hns_terrain" src="tiles\/levels\/[\w/-]+\.webp"/);
  }
  const urls = nodes.join('').match(/tiles\/levels\/[\w/-]+\.webp/g);
  assert.equal(urls.filter(url => url.includes('/' + theme + '/wall-')).length, 4 * size + 2);
  assert.equal(urls.filter(url => url.endsWith('/ivy.webp')).length, level <= 3 ? 2 : 0);
  assert.equal(urls.filter(url => url.endsWith('/torch.webp')).length, level <= 3 ? 0 : 4);
  assert.equal(urls.filter(url => url.endsWith("/glow.webp")).length, level <= 3 ? 0 : 4);
  assert.equal(urls.filter(url => url.endsWith("/wall-corner.webp")).length, 4);
  if (level <= 3) {
    const ivy = nodes.filter(node => node.includes('/ivy.webp'));
    assert.match(ivy[0], level === 1 ? /hns_nw/ : /hns_ne/);
    assert.match(ivy[1], level === 1 ? /hns_se/ : /hns_sw/);
  }
  for (const url of urls) {
    assert.deepEqual(fs.readFileSync(path.join(root, 'img', url)), fs.readFileSync(path.join(root, '../src/resources/images', url)));
  }
}
