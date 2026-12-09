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

const dictionaryScript = fs.readFileSync('resources/views/pages/dictionary/index.blade.php', 'utf8')
  .split('<script>')[1].split('</script>')[0];
const usageHtml = '<h3>Danh từ</h3><p>Đứng sau lượng từ.</p><h3>Lượng từ</h3>';
const examplesHtml = '<h3>Danh từ</h3><p>请给我一个碗。</p><h3>Lượng từ</h3><p>我想要一碗面。</p>';
const context = { word: '碗', pinyin: 'wǎn', definition: 'bát chén', level: '3' };

function makeDictionaryResult() {
  const makePanel = explanationView => {
    const status = {};
    const loading = { hidden: true };
    const content = { hidden: true };
    const retry = { hidden: true, addEventListener: (_, handler) => { retry.click = handler; } };
    return {
      status, loading, content, retry,
      dataset: { aiExplanation: '/dictionary/explanation', explanationView, ...context },
      querySelector: selector => ({
        '[role="status"]': status, '[data-loading]': loading,
        '[data-retry-explanation]': retry, '[data-explanation-content]': content,
      })[selector],
    };
  };
  const usage = makePanel('usage_html');
  const examples = makePanel('examples_html');
  const usagePane = { style: {}, contains: node => node === usage };
  const examplesPane = { style: {}, contains: node => node === examples };
  const makeTab = (id, active) => ({
    dataset: { tab: id }, classList: { contains: () => active, toggle() {} },
    addEventListener(_, handler) { this.click = handler; },
  });
  const usageTab = makeTab('tab-meanings', true);
  const examplesTab = makeTab('tab-examples', false);
  const partsOfSpeech = {
    children: [],
    hidden: true,
    get childElementCount() { return this.children.length; },
    append(...children) { this.children.push(...children); },
  };
  const result = {
    querySelector: selector => selector === '[data-word-parts-of-speech]' ? partsOfSpeech : null,
    querySelectorAll: selector => ({
      '.tab-btn': [usageTab, examplesTab], '.tab-pane': [usagePane, examplesPane], '[data-ai-explanation]': [usage, examples],
    })[selector],
  };
  return { result, usageTab, examplesTab, usagePane, examplesPane, usage, examples, partsOfSpeech };
}

test('a Chinese fallback uses one in-flight request for usage and grouped examples', async () => {
  const { result, usagePane, examplesPane, examplesTab, usage, examples, partsOfSpeech } = makeDictionaryResult();
  const noun = { dataset: { partOfSpeech: 'danh từ' } };
  const classifier = { dataset: { partOfSpeech: 'lượng từ' } };
  partsOfSpeech.children.push(noun);
  const html = '<section data-dictionary-result>碗</section>';
  const details = {
    hidden: true,
    querySelectorAll: selector => selector === '[data-dictionary-result]' && details.innerHTML === html ? [result] : [],
  };
  const translation = {
    dataset: { dictionaryTranslation: '/dictionary/translation', word: context.word, direction: 'zh-vi' },
    querySelector: selector => ({
      '[role="status"]': {}, '[data-loading]': {}, button: { style: {}, addEventListener() {} }, '[data-translation-details]': details,
    })[selector],
  };
  const requests = [];
  let finishExplanation;
  vm.runInNewContext(dictionaryScript, {
    document: {
      querySelectorAll: selector => selector === '[data-dictionary-translation]' ? [translation] : [],
      getElementById: id => ({ 'tab-meanings': usagePane, 'tab-examples': examplesPane })[id],
      createElement: tag => {
        assert.equal(tag, 'template');
        return { content: { children: [noun, classifier] } };
      },
      addEventListener: (_, handler) => handler(),
    },
    window: { location: { hash: '' }, HoaNguAccount: { async request(path, method, data) {
      requests.push({ path, method, ...data });
      if (path === '/dictionary/translation') {
        return { translations: [{ hanzi: context.word, pinyin: context.pinyin, meaning_vi: context.definition }], details_html: html };
      }
      return new Promise(resolve => { finishExplanation = resolve; });
    } } },
  });

  await new Promise(resolve => setImmediate(resolve));
  assert.equal(details.hidden, false);
  assert.deepEqual(requests, [
    { path: '/dictionary/translation', method: 'POST', word: context.word, direction: 'zh-vi', include_details: true },
    { path: '/dictionary/explanation', method: 'POST', ...context, level: 3, include_details: true },
  ]);
  assert.equal(usagePane.style.display, 'block');
  assert.equal(examplesPane.style.display, 'none');
  assert.equal(usage.loading.hidden, false);
  await examplesTab.click();
  assert.equal(examplesPane.style.display, 'block');
  assert.equal(requests.length, 2);
  finishExplanation({ usage_html: usageHtml, examples_html: examplesHtml, parts_of_speech_html: '<span>Danh từ</span><span>Lượng từ</span>' });
  await new Promise(resolve => setImmediate(resolve));
  assert.equal(usage.content.hidden, false);
  assert.equal(examples.content.hidden, false);
  assert.equal(usage.retry.hidden, true);
  assert.equal(examples.retry.hidden, true);
  assert.equal(usage.content.innerHTML, usageHtml);
  assert.equal(examples.content.innerHTML, examplesHtml);
  assert.equal(partsOfSpeech.hidden, false);
  assert.deepEqual(partsOfSpeech.children, [noun, classifier]);
  await examplesTab.click();
  assert.equal(requests.length, 2);
});

test('the examples tab supports automatic retry and a manual retry updates both tabs', async () => {
  const { result, usagePane, examplesPane, usage, examples } = makeDictionaryResult();
  let runRetry;
  const requests = [];
  vm.runInNewContext(dictionaryScript, {
    setTimeout: (callback, delay) => {
      assert.equal(delay, 350);
      runRetry = callback;
    },
    document: {
      querySelectorAll: selector => selector === '[data-dictionary-result]' ? [result] : [],
      getElementById: id => ({ 'tab-meanings': usagePane, 'tab-examples': examplesPane })[id],
      addEventListener: (_, handler) => handler(),
    },
    window: { location: { hash: '#tab-examples' }, HoaNguAccount: { async request(path, method, data) {
      requests.push({ path, method, ...data });
      if (requests.length < 3) throw Object.assign(new Error('Offline'), { retryable: true });
      return { usage_html: usageHtml, examples_html: examplesHtml };
    } } },
  });

  await new Promise(resolve => setImmediate(resolve));
  assert.equal(examplesPane.style.display, 'block');
  assert.equal(examples.status.textContent, 'Đang tự động thử lại…');
  assert.equal(usage.loading.hidden, false);
  assert.equal(examples.retry.hidden, true);

  runRetry();
  await new Promise(resolve => setImmediate(resolve));
  assert.equal(usage.loading.hidden, true);
  assert.equal(examples.retry.hidden, false);
  assert.equal(examples.content.hidden, true);
  await examples.retry.click();
  assert.equal(requests.length, 3);
  assert.equal(usage.content.innerHTML, usageHtml);
  assert.equal(examples.content.innerHTML, examplesHtml);
  assert.equal(usage.retry.hidden, true);
  assert.equal(examples.retry.hidden, true);
  assert.equal(examples.status.textContent, '');
});
