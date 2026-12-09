const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

function flashcards(progress = [], { fail = false, loadExamples, search = '', random = () => 0.99 } = {}) {
  const elements = new Map(), requests = [], notifications = [];
  class Element {
    constructor() {
      this.style = {}; this.handlers = {}; this.children = []; this.value = '';
      const classes = new Set();
      this.classList = { remove: c => classes.delete(c), toggle: c => classes.has(c) ? classes.delete(c) : classes.add(c), contains: c => classes.has(c) };
    }
    addEventListener(event, fn) { this.handlers[event] = fn; }
    click() { if (!this.disabled) return this.handlers.click?.(); }
    setAttribute() {}
    replaceChildren() { this.children = []; }
    appendChild(child) { this.children.push(child); }
    contains(node) { return node === this; }
    get offsetWidth() { assert.equal(this.style.transition, 'none'); assert.equal(this.classList.contains('flipped'), false); return 300; }
  }
  const el = id => { if (!elements.has(id)) elements.set(id, new Element()); return elements.get(id); };
  const hsk = new Element(); hsk.value = 'hsk1'; hsk.checked = true;
  const notebook = new Element(); notebook.value = 'notebook';
  const radios = [notebook, hsk];
  el('flashcard-filter').value = 'pending';
  const deck = ['a', 'b', 'c'].map(word => ({ word, definition: word }));
  const source = fs.readFileSync('resources/views/pages/flashcards/index.blade.php', 'utf8')
    .split('<script>')[1].split('</script>')[0]
    .replace('@json($decks)', JSON.stringify({ hsk1: deck }))
    .replace('@json($flashcardProgress)', JSON.stringify(progress));
  let failures = fail ? 1 : 0;
  vm.runInNewContext(source, {
    URLSearchParams, Math: Object.assign(Object.create(Math), { random }),
    document: { getElementById: el, createElement: () => new Element(), querySelector: () => radios.find(input => input.checked),
      querySelectorAll: () => radios, addEventListener: (event, fn) => { if (event === 'DOMContentLoaded') fn(); } },
    window: { location: { search }, HoaNguUI: { showToast() {} },
      HoaNguDialog: { notify: message => notifications.push(message) },
      HoaNguNotebook: { getAll: () => deck, nameFor: () => '' },
      HoaNguAccount: { request: async (path, _, data) => {
      if (path === '/flashcards/examples') return loadExamples(data);
      requests.push(data); if (failures-- > 0) throw new Error('Offline');
    } } },
  });
  return { el, requests, notifications, filter(mode) { el('flashcard-filter').value = mode; el('flashcard-filter').handlers.change(); } };
}

test('remembered words are excluded across decks and from follow-up rounds', async () => {
  const p = flashcards([{ word: 'a', level: 1, remembered: true }, { word: 'b', level: 1, remembered: false }, { word: 'c', level: 2, remembered: true }]);
  p.filter('new');
  assert.equal(p.el('btn-start-deck').disabled, true);
  p.filter('hard');
  assert.equal(p.el('flashcard-word-list').children.length, 1);
  p.el('btn-start-deck').click();
  assert.equal(p.el('card-front-hanzi').textContent, 'b');
  await p.el('btn-card-hard').click();
  p.el('btn-restart-deck').click();
  assert.equal(p.el('card-front-hanzi').textContent, 'b');
  await p.el('btn-card-good').click();
  assert.equal(p.el('btn-review-hard').disabled, true);
  assert.equal(p.el('btn-restart-deck').disabled, true);
  p.filter('pending');
  assert.equal(p.el('btn-start-deck').disabled, true);
  assert.equal(p.el('flashcard-empty-message').textContent, 'Bạn đã nhớ hết các từ trong bộ này.');
});

test('a session shuffles the remaining cards and reshuffles when continued', async () => {
  const draws = [0, 0.99];
  const p = flashcards([{ word: 'c', level: 1, remembered: true }], { random: () => draws.shift() });
  p.el('btn-start-deck').click();
  assert.equal(p.el('card-front-hanzi').textContent, 'b');
  await p.el('btn-card-hard').click();
  assert.equal(p.el('card-front-hanzi').textContent, 'a');
  await p.el('btn-card-hard').click();
  p.el('btn-restart-deck').click();
  assert.equal(p.el('card-front-hanzi').textContent, 'a');
  assert.equal(p.el('study-progress-text').textContent, '1 / 2 thẻ');
});

test('notebook and dictionary links also skip words remembered in HSK', () => {
  const progress = [{ word: 'a', level: 1, remembered: true }];
  const notebook = flashcards(progress, { search: '?source=notebook&notebook=1' });
  assert.equal(notebook.el('card-front-hanzi').textContent, 'b');
  assert.equal(notebook.el('study-progress-text').textContent, '1 / 2 thẻ');
  const single = flashcards(progress, { search: '?source=single&word=a' });
  assert.notEqual(single.el('flashcard-study').style.display, 'block');
  assert.deepEqual(single.notifications, ['Bạn đã nhớ từ a.']);
});

test('AI examples are requested on demand and a late response does not populate the next card', async () => {
  const words = [];
  let resolveFirst;
  const examples = [{ sentence_cn: '我学习中文。', pinyin: 'Wǒ xuéxí Zhōngwén.', sentence_vi: 'Tôi học tiếng Trung.' }];
  const p = flashcards([], { loadExamples: ({ word }) => {
    words.push(word);
    return word === 'a' ? new Promise(resolve => { resolveFirst = resolve; }) : { examples };
  } });
  p.el('btn-start-deck').click();
  assert.deepEqual(words, []);
  const first = p.el('btn-card-examples').click();
  assert.equal(p.el('btn-card-examples').disabled, true);
  await p.el('btn-card-good').click();
  assert.equal(p.el('btn-card-examples').disabled, false);

  await p.el('btn-card-examples').click();
  resolveFirst({ examples: [{ sentence_cn: '舊例句' }] });
  await first;

  assert.deepEqual(words, ['a', 'b']);
  assert.deepEqual(p.el('card-examples-list').children[0].children.map(node => node.textContent), Object.values(examples[0]));
  assert.equal(p.el('card-examples-list').children.length, 1);
});

test('failed save keeps current card and state; successful retry resets the back face', async () => {
  const p = flashcards([], { fail: true });
  p.el('btn-start-deck').click();
  p.el('btn-card-flip').click();
  p.el('the-flashcard').handlers.click({ target: p.el('card-back-audio') });
  assert.equal(p.el('the-flashcard').classList.contains('flipped'), true);
  await p.el('btn-card-good').click();
  assert.equal(p.el('card-front-hanzi').textContent, 'a');
  assert.equal(p.el('flashcard-word-list').children.length, 3);
  await p.el('btn-card-good').click();
  assert.equal(p.el('card-front-hanzi').textContent, 'b');
  assert.equal(p.el('the-flashcard').classList.contains('flipped'), false);
  assert.equal(p.requests.length, 2);
  assert.equal(p.el('flashcard-word-list').children.length, 2);
});
