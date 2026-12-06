const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

function account(authenticated, words = [], response = { ok: true, status: 200, json: async () => [] }) {
  const calls = [], messages = [], redirects = [];
  const context = {
    document: {
      getElementById: () => ({ textContent: JSON.stringify({ authenticated, words, notebooks: [{ id: 2, name: 'HSK' }, { id: 3, name: 'Du lịch' }] }) }),
      querySelector: () => ({ content: 'test-csrf' }),
    },
    location: { pathname: '/hsk/1', search: '', assign: url => redirects.push(url) },
    fetch: async (...args) => { calls.push(args); return response; },
    window: { addEventListener() {}, HoaNguUI: { showToast: (...args) => messages.push(args) } },
  };
  vm.runInNewContext(fs.readFileSync('resources/js/account.js', 'utf8'), context);
  return { notebook: context.window.HoaNguNotebook, calls, messages, redirects };
}

test('guest save redirects without issuing a mutation', async () => {
  const ctx = account(false);
  await ctx.notebook.save('你好');
  assert.equal(ctx.calls.length, 0);
  assert.equal(ctx.redirects[0], '/login?return_to=%2Fhsk%2F1');
});

test('cancelling destination selection does not issue a mutation', async () => {
  const ctx = account(true);
  ctx.notebook.openEditor = async () => false;
  assert.equal(await ctx.notebook.save('你好'), false);
  assert.equal(ctx.calls.length, 0);
  assert.equal(ctx.notebook.busy, false);
});

test('failed save preserves notebook and permits retry', async () => {
  const ctx = account(true, [], { ok: false, status: 500, json: async () => ({}) });
  ctx.notebook.openEditor = ({ action }) => action(2);
  await assert.rejects(() => ctx.notebook.save('你好'), /Vui lòng thử lại/);
  assert.equal(ctx.notebook.getAll().length, 0);
  assert.equal(ctx.notebook.busy, false);
});

test('save and move send the selected destination with CSRF', async () => {
  const ctx = account(true, [], { ok: true, status: 200, json: async () => [{ word: '你好', notebook_id: 2 }] });
  ctx.notebook.openEditor = ({ action }) => action(2);
  await ctx.notebook.save('你好', 'nǐ hǎo', 'Xin chào');
  assert.equal(ctx.notebook.isSaved('你好'), true);
  assert.equal(ctx.notebook.getAll(2).length, 1);
  assert.equal(ctx.notebook.getAll(3).length, 0);
  assert.equal(ctx.calls[0][1].method, 'POST');
  assert.equal(JSON.parse(ctx.calls[0][1].body).notebook_id, 2);
  assert.equal(ctx.calls[0][1].headers['X-CSRF-TOKEN'], 'test-csrf');
  ctx.notebook.openEditor = ({ action }) => action(3);
  await ctx.notebook.save('你好');
  assert.equal(ctx.calls[1][1].method, 'PATCH');
  assert.deepEqual(JSON.parse(ctx.calls[1][1].body), {word: '你好', notebook_id: 3});
});

test('expired session redirects and never reports a successful mutation', async () => {
  const ctx = account(true, [{ word: '你好', notebook_id: 2 }], { ok: false, status: 419 });
  await ctx.notebook.remove('你好', 2);
  assert.equal(ctx.redirects[0], '/login');
  assert.equal(ctx.notebook.isSaved('你好'), true);
  assert.equal(ctx.messages[0][1], 'error');
});
