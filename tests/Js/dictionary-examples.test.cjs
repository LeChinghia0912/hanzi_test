const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

test('a missing Vietnamese term renders a dictionary link for each suggested translation', async () => {
  const source = fs.readFileSync('resources/views/pages/dictionary/index.blade.php', 'utf8')
    .split('<script>')[1].split('</script>')[0];
  const status = {};
  const loading = {};
  const button = { style: {}, addEventListener() {} };
  const list = { replaceChildren: (...rows) => { list.rows = rows; } };
  const template = { content: { cloneNode() {
    const fields = { a: {}, '[data-hanzi]': {}, '[data-pinyin]': {}, '[data-meaning]': {} };
    return { querySelector: selector => fields[selector] };
  } } };
  const panel = {
    dataset: { dictionaryTranslation: '/dictionary/translation', lookupUrl: '/dictionary', word: 'tính năng', direction: 'vi-zh' },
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
      assert.equal(data.word, 'tính năng');
      return new Promise(resolve => { respond = resolve; });
    } } },
  });

  assert.equal(loading.hidden, false);
  const translations = [
    { hanzi: '功能', pinyin: 'gōngnéng', meaning_vi: 'tính năng, chức năng' },
    { hanzi: '性能', pinyin: 'xìngnéng', meaning_vi: 'tính năng, hiệu năng' },
  ];
  respond({ translations });
  await new Promise(resolve => setImmediate(resolve));
  assert.equal(loading.hidden, true);
  assert.equal(list.rows.length, translations.length);
  translations.forEach(({ hanzi, pinyin, meaning_vi }, index) => {
    const row = list.rows[index];
    assert.equal(row.querySelector('a').href, '/dictionary?word=' + encodeURIComponent(hanzi) + '&detail=1');
    assert.equal(row.querySelector('[data-hanzi]').textContent, hanzi);
    assert.equal(row.querySelector('[data-pinyin]').textContent, pinyin);
    assert.equal(row.querySelector('[data-meaning]').textContent, meaning_vi);
  });
});

test('a Chinese fallback preloads examples from the meanings tab and reuses the in-flight result', async () => {
  const source = fs.readFileSync('resources/views/pages/dictionary/index.blade.php', 'utf8')
    .split('<script>')[1].split('</script>')[0];
  const button = { style: {}, addEventListener() {} };
  const html = '<section data-dictionary-result>联络 · liánluò · liên lạc</section>';
  const usageText = {};
  const explanationContent = { hidden: true, querySelector: () => usageText };
  const context = { word: '联络', pinyin: 'liánluò', definition: 'liên lạc', level: '0' };
  const explanation = {
    dataset: { aiExplanation: '/dictionary/explanation', ...context },
    querySelector: selector => ({
      button, '[role="status"]': {}, '[data-loading]': {}, '[data-explanation-content]': explanationContent,
    })[selector],
  };
  const exampleList = { replaceChildren: (...rows) => { exampleList.rows = rows; } };
  const exampleFields = {
    '[data-sentence-cn]': {}, '[data-sentence-pinyin]': {}, '[data-sentence-vi]': {},
    '.btn-audio': { dataset: {}, setAttribute() {} },
  };
  const exampleTemplate = { content: { cloneNode: () => ({ querySelector: selector => exampleFields[selector] }) } };
  const examples = {
    dataset: { aiExamples: '/flashcards/examples', ...context },
    querySelector: selector => ({
      button, '[role="status"]': {}, '[data-loading]': {}, '[data-example-list]': exampleList, template: exampleTemplate,
    })[selector],
  };
  const meaningPane = { style: {}, contains: node => node === explanation };
  const examplePane = { style: {}, contains: node => node === examples };
  const makeTab = (id, active) => ({
    dataset: { tab: id }, classList: { contains: () => active, toggle() {} },
    addEventListener(_, handler) { this.click = handler; },
  });
  const meaningTab = makeTab('tab-meanings', true);
  meaningTab.dataset.prefetchExamples = '';
  const exampleTab = makeTab('tab-examples', false);
  const result = {
    querySelectorAll: selector => selector === '.tab-btn' ? [meaningTab, exampleTab] : [meaningPane, examplePane],
    querySelector: selector => ({ '[data-ai-explanation]': explanation, '[data-ai-examples]': examples })[selector],
  };
  const details = {
    hidden: true,
    querySelectorAll: selector => selector === '[data-dictionary-result]' && details.innerHTML === html ? [result] : [],
  };
  const panel = {
    dataset: { dictionaryTranslation: '/dictionary/translation', word: '联络', direction: 'zh-vi' },
    querySelector: selector => ({
      '[role="status"]': {}, '[data-loading]': {}, button, '[data-translation-details]': details,
    })[selector],
  };
  const requests = [];
  let finishExamples;
  vm.runInNewContext(source, {
    document: {
      querySelectorAll: selector => selector === '[data-dictionary-translation]' ? [panel] : [],
      getElementById: id => ({ 'tab-meanings': meaningPane, 'tab-examples': examplePane })[id],
      addEventListener: (_, handler) => handler(),
    },
    window: { location: { hash: '' }, HoaNguAccount: { async request(path, method, data) {
      requests.push({ path, ...data });
      if (path === '/dictionary/translation') {
        return { translations: [{ hanzi: '联络', pinyin: 'liánluò', meaning_vi: 'liên lạc' }], details_html: html };
      }
      if (path === '/dictionary/explanation') {
        return { explanation: { meaning: 'Liên lạc', usage: 'Dùng khi giữ liên lạc với ai đó.' } };
      }
      return new Promise(resolve => { finishExamples = resolve; });
    } } },
  });

  await new Promise(resolve => setImmediate(resolve));
  assert.equal(details.hidden, false);
  assert.deepEqual(requests, [
    { path: '/dictionary/translation', word: '联络', direction: 'zh-vi', include_details: true },
    { path: '/dictionary/explanation', ...context, level: 0 },
    { path: '/flashcards/examples', ...context, level: 0 },
  ]);
  assert.equal(meaningPane.style.display, 'block');
  assert.equal(examplePane.style.display, 'none');
  assert.equal(explanationContent.hidden, false);
  assert.equal(usageText.textContent, 'Dùng khi giữ liên lạc với ai đó.');
  await exampleTab.click();
  assert.equal(requests.length, 3);
  finishExamples({ examples: [{ sentence_cn: '请跟我联络。', pinyin: 'Qǐng gēn wǒ liánluò.', sentence_vi: 'Hãy liên lạc với tôi.' }] });
  await new Promise(resolve => setImmediate(resolve));
  await exampleTab.click();
  assert.equal(requests.length, 3);
  assert.equal(exampleList.rows.length, 1);
  assert.equal(exampleFields['[data-sentence-cn]'].textContent, '请跟我联络。');
  assert.equal(exampleFields['[data-sentence-pinyin]'].textContent, 'Qǐng gēn wǒ liánluò.');
  assert.equal(exampleFields['[data-sentence-vi]'].textContent, 'Hãy liên lạc với tôi.');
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

test('the dictionary examples tab loads on demand and automatically retries a temporary error', async () => {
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
  let runRetry;
  vm.runInNewContext(source, {
    setTimeout: (callback, delay) => {
      assert.equal(delay, 350);
      runRetry = callback;
    },
    document: {
      querySelectorAll: selector => selector === '[data-dictionary-result]' ? [result] : [],
      getElementById: id => id === 'tab-examples' ? pane : null,
      addEventListener: (_, handler) => handler(),
    },
    window: { location: { hash: '' }, HoaNguAccount: { async request(path, method, data) {
      requests.push({ path, method, ...data });
      if (requests.length === 1) throw Object.assign(new Error('Offline'), { retryable: true });
      return { examples };
    } } },
  });

  assert.equal(requests.length, 0);
  const load = tab.click();
  await new Promise(resolve => setImmediate(resolve));
  assert.equal(pane.style.display, 'block');
  assert.equal(retry.style.display, 'none');
  assert.equal(loading.hidden, false);
  assert.equal(status.textContent, 'Đang tự động thử lại…');
  await tab.click();
  assert.equal(requests.length, 1);
  runRetry();
  await load;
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
