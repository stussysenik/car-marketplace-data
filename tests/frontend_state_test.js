const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const test = require('node:test');

const source = fs.readFileSync('assets/app.js', 'utf8');
const context = { window: {}, document: undefined, console, URLSearchParams };
vm.runInNewContext(source, context, { filename: 'assets/app.js' });
const { domain } = context.window.timelessDomain ? { domain: context.window.timelessDomain } : {};

test('toggleId returns a new immutable collection', () => {
  const original = ['one'];
  const next = domain.toggleId(original, 'two');
  assert.deepEqual(Array.from(next), ['one', 'two']);
  assert.deepEqual(Array.from(original), ['one']);
  assert.notStrictEqual(next, original);
});

test('serializeFilters omits empty values and keeps URL-safe state', () => {
  const query = domain.serializeFilters({ q: 'BMW 320d', make: '', sort: 'longevity' }, ['q', 'make', 'sort']);
  assert.equal(query, 'q=BMW+320d&sort=longevity');
});

test('nextIndex wraps a gallery cursor without mutating it', () => {
  assert.equal(domain.nextIndex(0, 4, -1), 3);
  assert.equal(domain.nextIndex(3, 4, 1), 0);
  assert.equal(domain.nextIndex(2, 0, 1), 0);
});
