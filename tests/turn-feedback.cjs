const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
let client;
const messages = [];
const warnings = [];
vm.runInNewContext(fs.readFileSync(require.resolve('../bga-hacknslash/hacknslash.js'), 'utf8'), {
  define: (_, factory) => { client = factory({stopEvent() {}}, (_, parent, proto) => proto); },
  ebg: {core: {}}, _: text => text, console: {warn: msg => warnings.push(msg)}
});
client.constructor();
client.gamedatas = {players: {1: {name: 'Alice'}, 2: {name: 'B & C'}}, gamestate: {multiactive: ['1','2']}};
client.player_id = 1;
client.isCurrentPlayerActive = () => client.gamedatas.gamestate.multiactive.includes('1');
client.inherited = (args, replacement) => {
  const [text, data] = replacement || args;
  if (typeof data === 'string') messages.push([text, data]);
  else return text.replace('${action_players}', data.action_players);
};
const title = '${action_players} must choose an action';
assert.equal(client.format_string_recursive(title, {}), 'Alice must choose an action');
client.gamedatas.gamestate.multiactive = ['2'];
assert.equal(client.format_string_recursive(title, {}), 'B &amp; C must choose an action');
client.bgaPerformAction = async () => { client.showMessage('Server detail', 'error'); };
(async () => {
  await client.performGameAction('actMove', {tile_id: 3});
  assert.equal(messages.length, 1);
  assert.equal(messages[0][1], 'info');
  assert.ok(!messages[0][0].includes('Server detail'));
  assert.equal(warnings.length, 1);
  client.showMessage('Connection lost', 'error');
  assert.equal(messages[1][1], 'error');
})();

for (const rank of [1, 2, 3]) {
  const card = client.powerCardLabel({name: 'Projection', rank, free_triggers: ['afterDash']});
  assert.equal(card.name, 'Projection — Gratuit après Dash');
  assert.equal(card.condition, 'Gratuit après Dash');
}
assert.equal(client.powerCardLabel({name: 'Jump', free_triggers: ['afterMove']}).condition, '');
