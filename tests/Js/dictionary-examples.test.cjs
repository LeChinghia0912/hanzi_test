const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

test('a missing Vietnamese term automatically renders the translation fallback', async () => {
  const source = fs.readFileSync('resources/views/pages/dictionary/index.blade.php', 'utf8')
    .split('<script>')[1].split('</script>')[0];
  const status = {};
  const loading = {};
  const button = { style: {}, addEventListener() {} };
  const list = { replaceChildren: (...rows) => { list.rows = rows; } };
  const fields = { '[data-hanzi]': {}, '[data-pinyin]': {}, '[data-meaning]': {} };
  const template = { content: { cloneNode: () => ({ querySelector: selector => fields[selector] }) } };
  const panel = {
    dataset: { dictionaryTranslation: '/dictionary/translation', word: 'đơn giản', direction: 'vi-zh' },
    querySelector: selector => ({ '[role="status"]': status, '[data-loading]': loading, button, '[data-translation-results]': list, template })[selector],
  };
  let respond;
  vm.runInNewContext(source, {
    document: {
      querySelectorAll: selector => selector === '[data-dictionary-translation]' ? [panel] : [],
      getElementById: () => null, addEventListener: (_, handler) => handler(),
    },
    window: { HoaNguAccount: { request(path, method, data) {
      assert.equal(path, '/dictionary/translation');
      assert.equal(method, 'POST');
      assert.equal(data.direction, 'vi-zh');
      assert.equal(data.word, 'đơn giản');
      return new Promise(resolve => { respond = resolve; });
    } } },
  });

  assert.equal(loading.hidden, false);
  respond({ translations: [{ hanzi: '简单', pinyin: 'jiǎndān', meaning_vi: 'đơn giản' }] });
  await new Promise(resolve => setImmediate(resolve));
  assert.equal(loading.hidden, true);
  assert.equal(list.rows.length, 1);
  assert.equal(fields['[data-hanzi]'].textContent, '简单');
  assert.equal(fields['[data-pinyin]'].textContent, 'jiǎndān');
  assert.equal(fields['[data-meaning]'].textContent, 'đơn giản');
});

test('the active meanings tab loads automatically, shows progress, and permits retry after a failure', async () => {
  const source = fs.readFileSync('resources/views/pages/dictionary/index.blade.php', 'utf8')
    .split('<script>')[1].split('</script>')[0];
  const requests = [];
  const status = {};
  const meaning = {};
  const usage = {};
  const loading = { hidden: true };
  const content = { hidden: true, querySelector: selector => selector === '[data-explanation-meaning]' ? meaning : usage };
  const button = { style: {}, addEventListener: (_, handler) => { button.click = handler; } };
  const panel = {
    dataset: { aiExplanation: '/dictionary/explanation', word: '碗', pinyin: 'wǎn', definition: 'bát chén', level: '3' },
    querySelector: selector => ({ '[role="status"]': status, button, '[data-explanation-content]': content, '[data-loading]': loading })[selector],
  };
  const pane = { style: {}, contains: element => element === panel };
  let initialLoad;
  let failInitialRequest;
  const tab = {
    dataset: { tab: 'tab-meanings' }, classList: { toggle() {}, contains: () => true },
    addEventListener: (_, handler) => { tab.click = () => { initialLoad = handler(); }; },
  };
  const result = {
    querySelector: selector => selector === '[data-ai-explanation]' ? panel : null,
    querySelectorAll: selector => selector === '.tab-btn' ? [tab] : [pane],
  };
  vm.runInNewContext(source, {
    document: {
      querySelectorAll: selector => selector === '[data-dictionary-result]' ? [result] : [],
      getElementById: id => id === 'tab-meanings' ? pane : null,
      addEventListener: (_, handler) => handler(),
    },
    window: { location: { hash: '' }, HoaNguAccount: { async request(path, method, data) {
      requests.push({ path, method, ...data });
      if (requests.length === 1) return new Promise((_, reject) => { failInitialRequest = reject; });
      return { explanation: { meaning: 'Cái bát hoặc chén.', usage: '一碗饭 nghĩa là một bát cơm.' } };
    } } },
  });

  assert.deepEqual(requests, [{ path: '/dictionary/explanation', method: 'POST', word: '碗', pinyin: 'wǎn', definition: 'bát chén', level: 3 }]);
  assert.equal(status.textContent, 'Đang tải giải thích…');
  assert.equal(loading.hidden, false);
  assert.equal(content.hidden, true);
  assert.equal(button.style.display, 'none');

  failInitialRequest(new Error('Offline'));
  await initialLoad;
  assert.equal(loading.hidden, true);
  assert.equal(button.style.display, '');

  await button.click();
  tab.click();
  assert.equal(requests.length, 2);
  assert.equal(loading.hidden, true);
  assert.equal(button.style.display, 'none');
  assert.equal(content.hidden, false);
  assert.equal(meaning.textContent, 'Cái bát hoặc chén.');
  assert.equal(usage.textContent, '一碗饭 nghĩa là một bát cơm.');
  assert.equal(status.textContent, '');
});

test('the dictionary examples tab loads on demand, retries errors and renders the result once', async () => {
  const source = fs.readFileSync('resources/views/pages/dictionary/index.blade.php', 'utf8')
    .split('<script>')[1].split('</script>')[0];
  const requests = [];
  const examples = [
    { sentence_cn: '我想要一碗面。', pinyin: 'Wǒ xiǎng yào yì wǎn miàn.', sentence_vi: 'Tôi muốn một bát mì.' },
    { sentence_cn: '请给我一个碗。', pinyin: 'Qǐng gěi wǒ yí ge wǎn.', sentence_vi: 'Vui lòng cho tôi một cái bát.' },
  ];
  const status = {};
  const loading = { hidden: true };
  const retry = { style: {}, addEventListener: (_, handler) => { retry.click = handler; } };
  const list = { replaceChildren: (...rows) => { list.rows = rows; } };
  const template = { content: { cloneNode() {
    const nodes = new Map();
    return { querySelector(selector) {
      if (!nodes.has(selector)) nodes.set(selector, { dataset: {}, setAttribute() {} });
      return nodes.get(selector);
    } };
  } } };
  const panel = {
    dataset: { aiExamples: '/flashcards/examples', word: '碗', pinyin: 'wǎn', definition: 'cái bát', level: '3' },
    querySelector: selector => ({ '[role="status"]': status, button: retry, '[data-example-list]': list, '[data-loading]': loading, template })[selector],
  };
  const pane = { style: {}, contains: element => element === panel };
  const tab = { dataset: { tab: 'tab-examples' }, classList: { toggle() {}, contains: () => false }, addEventListener: (_, handler) => { tab.click = handler; } };
  const result = { querySelector: selector => selector === '[data-ai-examples]' ? panel : null, querySelectorAll: selector => selector === '.tab-btn' ? [tab] : [pane] };
  vm.runInNewContext(source, {
    document: {
      querySelectorAll: selector => selector === '[data-dictionary-result]' ? [result] : [],
      getElementById: id => id === 'tab-examples' ? pane : null,
      addEventListener: (_, handler) => handler(),
    },
    window: { location: { hash: '' }, HoaNguAccount: { async request(path, method, data) {
      requests.push({ path, method, ...data });
      if (requests.length === 1) throw new Error('Offline');
      return { examples };
    } } },
  });

  assert.equal(requests.length, 0);
  await tab.click();
  assert.equal(pane.style.display, 'block');
  assert.equal(retry.style.display, '');
  assert.match(status.textContent, /thử lại/);

  await retry.click();
  await tab.click();
  assert.equal(requests.length, 2);
  assert.deepEqual(requests[1], { path: '/flashcards/examples', method: 'POST', word: '碗', pinyin: 'wǎn', definition: 'cái bát', level: 3 });
  assert.equal(retry.style.display, 'none');
  assert.equal(loading.hidden, true);
  assert.equal(status.textContent, '');
  assert.equal(list.rows.length, 2);
  list.rows.forEach((row, index) => {
    assert.equal(row.querySelector('[data-sentence-cn]').textContent, examples[index].sentence_cn);
    assert.equal(row.querySelector('[data-sentence-pinyin]').textContent, examples[index].pinyin);
    assert.equal(row.querySelector('[data-sentence-vi]').textContent, examples[index].sentence_vi);
    assert.equal(row.querySelector('.btn-audio').dataset.word, examples[index].sentence_cn);
  });
});
