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
for (const [language, keywords, files, sample] of [
  ['JavaScript', ['_'], ['hacknslash.js'], 'Free after Dash'],
  ['PHP', ['clienttranslate', 'totranslate'], php, 'The Portcullis']
]) {
  const catalog = extract(language, keywords, files);
  assert.ok(catalog.includes('msgid "' + sample + '"'), language);
  assert.equal(catalog, extract(language, keywords, ['--from-code=UTF-8', ...files]));
  console.log(language, catalog.match(/^msgid /gm).length, 'messages');
}

const vm = require('node:vm');
const french = new Map([
  ['Fireball', 'Boule de feu'], ['Free after Dash', 'Gratuit après Dash'],
  ['Goblins', 'Gobelins'], ['Slasher', 'Trancheur']
]);
let game;
vm.runInNewContext(fs.readFileSync(path.join(cwd, 'hacknslash.js'), 'utf8'), {
  define: (_, factory) => { game = factory({}, (_, parent, proto) => proto); },
  ebg: {core: {}}, _: text => french.get(text) || text
});
game.gamedatas = {monsters: {1: {name: 'Goblins'}}, bosses: {slasher: {name: 'Slasher'}}};
assert.equal(game.powerCardLabel({name: 'Fireball'}).name, 'Boule de feu');
assert.equal(game.powerCardLabel({name: 'Projection', free_triggers: ['afterDash']}).name, 'Projection — Gratuit après Dash');
assert.equal(game.getEntityInfo({type: 'monster', type_arg: 1}).label, 'Gobelins');
assert.equal(game.getEntityInfo({type: 'boss', boss_key: 'slasher'}).label, 'Trancheur');
