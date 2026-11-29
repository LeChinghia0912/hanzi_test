const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

function account(authenticated, words = [], response = { ok: true, status: 200, json: async () => [] }) {
  const calls = [], messages = [], redirects = [];
  const context = {
    document: {
      getElementById: () => ({ textContent: JSON.stringify({ authenticated, words }) }),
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
  await ctx.notebook.toggle('你好');
  assert.equal(ctx.calls.length, 0);
  assert.equal(ctx.redirects[0], '/login?return_to=%2Fhsk%2F1');
});

test('failed save preserves notebook and permits retry', async () => {
  const ctx = account(true, [], { ok: false, status: 500, json: async () => ({}) });
  await ctx.notebook.toggle('你好');
  assert.equal(ctx.notebook.getAll().length, 0);
  assert.equal(ctx.notebook.busy, false);
  assert.equal(ctx.messages[0][1], 'error');
});

test('successful save uses CSRF and updates state from server', async () => {
  const ctx = account(true, [], { ok: true, status: 200, json: async () => [{ word: '你好' }] });
  await ctx.notebook.toggle('你好', 'nǐ hǎo', 'Xin chào');
  assert.equal(ctx.notebook.isSaved('你好'), true);
  assert.equal(ctx.calls[0][1].method, 'POST');
  assert.equal(ctx.calls[0][1].headers['X-CSRF-TOKEN'], 'test-csrf');
  await ctx.notebook.toggle('你好');
  assert.equal(ctx.calls[1][1].method, 'DELETE');
});

test('expired session redirects and never reports a successful mutation', async () => {
  const ctx = account(true, [{ word: '你好' }], { ok: false, status: 419 });
  await ctx.notebook.remove('你好');
  assert.equal(ctx.redirects[0], '/login');
  assert.equal(ctx.notebook.isSaved('你好'), true);
  assert.equal(ctx.messages[0][1], 'error');
});
