const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

test('popups queue, cancel safely, render text and restore focus and scrolling', async () => {
  const active = [], originalFocus = { isConnected: true, focus() { this.restored = true; } };
  let focused;
  const body = { style: { overflow: 'auto' }, appendChild: node => active.push(node) };
  class Element {
    constructor(tag) { this.tag = tag; this.handlers = {}; this.children = []; }
    setAttribute() {}
    addEventListener(type, callback) { this.handlers[type] = callback; }
    append(...nodes) { this.children.push(...nodes); }
    appendChild(node) { this.children.push(node); }
    showModal() { this.open = true; }
    close(value) { this.returnValue = value; this.handlers.close(); }
    focus() { focused = this; }
    remove() { active.splice(active.indexOf(this), 1); }
  }
  const context = { window: {}, document: { body, activeElement: originalFocus, createElement: tag => new Element(tag) } };
  vm.runInNewContext(fs.readFileSync('resources/js/dialog.js', 'utf8'), context);
  const api = context.window.HoaNguDialog;
  const confirmation = api.confirm('<img src=x onerror=alert(1)>');
  const notification = api.notify('Next');
  await Promise.resolve();
  assert.equal(active.length, 1);
  assert.equal(active[0].children[1].textContent, '<img src=x onerror=alert(1)>');
  assert.equal(body.style.overflow, 'hidden');
  assert.equal(focused, active[0].children[2].children[0]);
  let stopped = false;
  active[0].handlers.keydown({ stopPropagation() { stopped = true; } });
  assert.equal(stopped, true);
  active[0].handlers.cancel({ preventDefault() {} });
  assert.equal(await confirmation, false);
  await Promise.resolve();
  assert.equal(active.length, 1);
  assert.equal(active[0].children[1].textContent, 'Next');
  active[0].children[2].children[0].handlers.click();
  assert.equal(await notification, true);
  assert.equal(body.style.overflow, 'auto');
  assert.equal(active.length, 0);
  assert.equal(originalFocus.restored, true);
  const approved = api.confirm('Delete?');
  await Promise.resolve();
  active[0].children[2].children[1].handlers.click();
  assert.equal(await approved, true);
});
