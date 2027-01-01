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
