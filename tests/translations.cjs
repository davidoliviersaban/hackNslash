const assert = require('node:assert/strict');
const {execFileSync} = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const cwd = path.join(__dirname, '../bga-hacknslash');
const php = ['.', 'modules', 'modules/material'].flatMap(dir =>
  fs.readdirSync(path.join(cwd, dir)).filter(file => file.endsWith('.php')).map(file => path.join(dir, file))
);
function extract(language, keywords, files) {
  return execFileSync('xgettext', ['-L', language, '-k', ...keywords.map(k => '-k' + k),
    '--omit-header', '--no-location', '--no-wrap', '-o', '-', ...files], {cwd, encoding: 'utf8'});
}
const french = new Map(Object.entries(JSON.parse(execFileSync('php', [
  '-r', "echo json_encode(require 'modules/material/fr.inc.php');"
], {cwd, encoding: 'utf8'}))));
const variables = text => (text.match(/\$\{\w+\}/g) || []).sort();
function checkTranslation(key) {
  const translation = french.get(key);
  assert.ok(translation?.trim(), 'Missing French translation: ' + key);
  assert.deepEqual(variables(translation), variables(key), key);
}
checkTranslation('hacknslash_displayed');
for (const option of Object.values(require('../bga-hacknslash/gameoptions.json'))) {
  for (const item of [option, ...Object.values(option.values)]) {
    checkTranslation(item.name);
    if (item.description) checkTranslation(item.description);
  }
}
for (const [language, keywords, files, sample] of [
  ['JavaScript', ['_'], ['hacknslash.js'], 'Free after a movement power'],
  ['PHP', ['clienttranslate', 'totranslate'], php, 'The Portcullis']
]) {
  const catalog = extract(language, keywords, files);
  assert.ok(catalog.includes('msgid "' + sample + '"'), language);
  assert.equal(catalog, extract(language, keywords, ['--from-code=UTF-8', ...files]));
  for (const match of catalog.matchAll(/^msgid (".*")$/gm)) checkTranslation(JSON.parse(match[1]));
  console.log(language, catalog.match(/^msgid /gm).length, 'messages');
}

const vm = require('node:vm');
let game;
vm.runInNewContext(fs.readFileSync(path.join(cwd, 'hacknslash.js'), 'utf8'), {
  define: (_, factory) => { game = factory({}, (_, parent, proto) => proto); },
  ebg: {core: {}}, _: text => "native:" + text
});
game.setTableLanguage({language: 'fr', translations: Object.fromEntries(french)});
game.inherited = (_, params) => params;
assert.equal(game.format_string_recursive('Hero moves.', {})[0], french.get('Hero moves.'));
game.gamedatas = {monsters: {1: {name: 'Goblins'}}, bosses: {slasher: {name: 'Slasher'}}};
game.gamedatas.players = {1: {name: 'Fireball'}};
game.player_id = 1;
game.isCurrentPlayerActive = () => true;
const [title, args] = game.format_string_recursive('${action_players} must choose an action', {});
assert.equal(title, '${action_players} doit choisir une action');
assert.equal(args.action_players, 'Fireball');
assert.equal(game.powerCardLabel({name: 'Fireball'}).name, 'Boule de feu');
assert.equal(game.powerCardLabel({name: 'Projection', free_triggers: ['afterMovementPower']}).name, 'Projection — Gratuit après un pouvoir de mouvement');
assert.equal(game.getEntityInfo({type: 'monster', type_arg: 1}).label, 'Gobelins');
assert.equal(game.getEntityInfo({type: 'boss', boss_key: 'slasher'}).label, 'Trancheur');

assert.match(game.renderMonsterEffectIcons({shield: true}), /alt="Bouclier"/);
game.hasReinforceEffect = () => true;
game.hasActiveShield = game.hasSpiky = () => false;
assert.match(game.renderEntityEffects({}), /title="Renforcement"/);
const server = extract('PHP', ['clienttranslate', 'totranslate'], php);
assert.match(server, /msgid "Choose a card on cooldown\."/);
assert.match(server, /msgid "Reinforce"/);

game.setTableLanguage({language: 'en', translations: []});
assert.equal(game.powerCardLabel({name: 'Fireball'}).name, 'Fireball');
game.setTableLanguage({});
assert.equal(game.powerCardLabel({name: 'Fireball'}).name, 'native:Fireball');
