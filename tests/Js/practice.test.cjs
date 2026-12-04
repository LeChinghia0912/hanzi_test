const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const { webcrypto } = require('node:crypto');

function practice(count = 45, practiced = [], failSave = false) {
  const words = Array.from({ length: count }, (_, i) => ({ word: `word${i}`, pinyin: `p${i}`, meaning: `meaning${i}` }));
  const elements = new Map(), requests = [];
  class Element {
    constructor() { this.style = {}; this.dataset = {}; this.handlers = {}; this.children = []; }
    addEventListener(event, fn) { this.handlers[event] = fn; }
    click() { if (!this.disabled) return this.handlers.click?.(); }
    setAttribute(name, value) { this[name] = value; }
    getAttribute(name) { return name === 'data-val' ? this.dataset.val : this[name]; }
    replaceChildren() { this.children = []; }
    appendChild(child) { this.children.push(child); }
    querySelectorAll() { return this.children; }
  }
  const el = id => { if (!elements.has(id)) elements.set(id, new Element()); return elements.get(id); };
  let failures = failSave ? 1 : 0;
  const source = fs.readFileSync('resources/views/pages/practice/index.blade.php', 'utf8')
    .split('<script>')[1].split('</script>')[0]
    .replace('@json($words)', JSON.stringify(words))
    .replace('@json($practicedWords)', JSON.stringify(practiced))
    .replaceAll('@json($level)', '1');
  vm.runInNewContext(source, {
    crypto: webcrypto, Uint8Array,
    document: { getElementById: el, createElement: () => new Element(), addEventListener: (_, fn) => fn() },
    window: { HoaNguAccount: { request: async (_, __, payload) => {
      requests.push(JSON.parse(JSON.stringify(payload)));
      if (failures-- > 0) throw new Error('Offline');
    } } },
  });
  async function finish(wrongAt = -1) {
    const round = [];
    while (el('quiz-wrapper').style.display !== 'none') {
      const word = el('quiz-question-word').textContent;
      const correct = words.find(item => item.word === word).meaning;
      const wrong = round.length === wrongAt;
      round.push(word);
      el('quiz-options-container').children.find(button => (button.textContent === correct) !== wrong).click();
      el('btn-next-question').click();
    }
    await new Promise(resolve => setImmediate(resolve));
    return round;
  }
  return { el, finish, requests };
}

test('45 words continue as 20, 20, 5 without repeats, then allow review', async () => {
  const p = practice();
  const first = await p.finish();
  p.el('btn-continue-quiz').click();
  const second = await p.finish();
  p.el('btn-continue-quiz').click();
  const third = await p.finish();
  assert.deepEqual([first.length, second.length, third.length], [20, 20, 5]);
  assert.equal(new Set([...first, ...second, ...third]).size, 45);
  assert.equal(p.el('practice-coverage-bar').value, 45);
  assert.equal(new Set(p.requests.map(r => r.attempt_id)).size, 3);
  p.el('btn-continue-quiz').click();
  assert.equal((await p.finish()).length, 20);
});

test('reload skips saved words; retry keeps the same set; mistakes review only wrong words', async () => {
  const p = practice(25, Array.from({ length: 20 }, (_, i) => `word${i}`));
  const round = await p.finish(0);
  assert.equal(round.length, 5);
  assert.ok(round.every(word => Number(word.slice(4)) >= 20));
  p.el('btn-retry-quiz').click();
  const retry = await p.finish(0);
  assert.deepEqual([...retry].sort(), [...round].sort());
  p.el('btn-review-mistakes').click();
  assert.deepEqual(await p.finish(), [retry[0]]);
  assert.equal(p.el('btn-review-mistakes').style.display, 'none');
});

test('failed save preserves attempt and blocks continuation until retry succeeds', async () => {
  const p = practice(25, [], true);
  await p.finish();
  assert.equal(p.el('practice-coverage-bar').value, 0);
  assert.equal(p.el('btn-continue-quiz').disabled, true);
  await p.el('btn-save-result').click();
  assert.equal(p.requests[0].attempt_id, p.requests[1].attempt_id);
  assert.deepEqual(p.requests[0].answers, p.requests[1].answers);
  assert.equal(p.el('practice-coverage-bar').value, 20);
  assert.equal(p.el('btn-continue-quiz').disabled, false);
});

test('insufficient vocabulary does not submit an empty result', () => {
  const p = practice(3);
  assert.equal(p.requests.length, 0);
  assert.equal(p.el('quiz-options-container').children.length, 0);
});
