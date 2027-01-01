const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const src = fs.readFileSync(require.resolve('../bga-hacknslash/hacknslash.js'), 'utf8');

let client;
vm.runInNewContext(src, {
  define: (_, factory) => { client = factory({}, (_, parent, proto) => proto); },
  ebg: {core: {}}, _: text => text
});

assert.equal(client.boardScale(1180, 810, 540, 540), 1.5);
assert.equal(client.boardScale(566, 900, 540, 540), 1);
assert.equal(client.boardScale(400, 900, 540, 540), 1);
assert.equal(client.boardScale(3000, 3000, 400, 400), 2);
assert.equal(client.boardScale(1180, 0, 540, 540), 1);

const board = {style: {width: '534px', height: '534px', zoom: '1.5'}};
const main = {get clientWidth() { return Math.max(622, (534 + 4) * (Number(board.style.zoom) || 1) + 22); }};
const style = {borderLeftWidth: '2px', borderRightWidth: '2px', paddingLeft: '11px', paddingRight: '11px'};
vm.runInNewContext(src, {
  define: (_, factory) => { client = factory({}, (_, parent, proto) => proto); },
  ebg: {core: {}}, _: text => text,
  $: id => ({hns_board: board, hns_main: main})[id],
  window: {getComputedStyle: () => style, innerHeight: 2000}
});
client.fitBoardToPanel();
assert.equal(board.style.zoom, '1.1');
