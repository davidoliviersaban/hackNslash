const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const src = fs.readFileSync(path.join(__dirname, '../bga-hacknslash/hacknslash.js'), 'utf8');
const nodes = {};
const actions = [];
let client;
vm.runInNewContext(src, {
  define: (_, factory) => { client = factory({}, (_, parent, proto) => proto); },
  ebg: {core: {}},
  _: text => text,
  $: id => nodes[id]
});
client.constructor();
client.gamedatas = {
  gamestate: {name: 'playerTurn'}, players: {1: {}}, level: 2,
  player_powers: {9: {id: 9, player_id: 1, power_key: 'attack', slot: 1, cooldown: 2}},
  bonus_cards: {attack: {damage: 1}}
};
client.player_id = 1;
client.isCurrentPlayerActive = client.checkAction = () => true;
client.bgaPerformAction = (name, args) => actions.push([name, args]);
client.clearSelectedPower = () => {};
client.confirmationDialog = (_, confirm) => confirm();
client.shadowArmed = {};
client.renderShadow();
const panel = nodes.hns_shadow = {classList: {toggle() {}}};
nodes.hns_hand = panel;
client.gamedatas.shadow = {points: 0, used: {}, passed: {}, total: 0};
client.renderShadow();
assert.match(panel.innerHTML, /6\+ \/ D6 · 17 %/);
const click = key => client.onShadowClick({target: {closest: () => ({getAttribute: () => key})}});
click('frenzy');
assert.equal(actions[0][0], 'actFrenzy');
client.notif_shadowChanged({args: {shadow: {points: 1, total: 1, used: {1:['frenzy']}, passed: {}}}});
assert.match(panel.innerHTML, /data-temptation="frenzy" disabled/);
assert.match(panel.innerHTML, /5\+ \/ D6 · 33 %/);
click('impatience');
click('violence');
client.selectedPowerKey = 'attack';
client.selectedPowerSlot = 1;
client.playSelectedPower({target_entity_id: 27});
assert.deepEqual(actions[1], ['actPlayCard', {target_entity_id: 27, card_id: 9, violence: 1, impatience: 1}]);
client.gamedatas.shadow.points = 3;
assert.match(client.shadowRisk(), /Défaite.*67 %/);
assert.match(client.shadowRewardLabel(), /3 → 1/);
client.gamedatas.shadow.points = 4;
client.renderShadow();
assert.doesNotMatch(panel.innerHTML, /data-temptation/);
console.log('Shadow UI checks passed');
