import { test } from 'node:test';
import assert from 'node:assert/strict';
import { NAMES, readForm, writeForm } from '../src/common/editor/pageForm.js';

const saved = {
  title: 'Rules',
  slug: 'rules',
  icon: null,
  content: 'a\r\nb',
  contentType: 'bbcode',
  newlineMode: 'preserve',
  isPublished: true,
  isHidden: false,
  isRestricted: false,
  allowScripts: false,
  metaDescription: null,
  visibleGroups: null,
  parentId: null,
  redirectImmediate: false,
  showNavigation: false,
  ogImage: null,
  noIndex: false,
  isPinned: true,
  pinnedIcon: 'fas fa-book',
  pinnedLabel: null,
  breadcrumbsCss: null,
};

test('a saved page that nobody touched is sent back unchanged', () => {
  assert.deepEqual(writeForm(readForm(saved)), { ...saved, content: 'a\nb' });
});

test('a new page starts with safe values', () => {
  const form = writeForm({ ...readForm(null, 'markdown'), title: ' New ' });

  assert.deepEqual(
    [form.title, form.contentType, form.isPublished, form.allowScripts, form.visibleGroups, form.showNavigation],
    ['New', 'markdown', false, false, null, true]
  );
});

test('the order in which groups are picked is not a change', () => {
  const form = readForm(saved);

  assert.deepEqual(writeForm({ ...form, visibleGroups: [4, 3] }), writeForm({ ...form, visibleGroups: [3, 4] }));
});

test('an author does not send what only a manager may set', () => {
  const sent = Object.keys(writeForm(readForm(saved), false));

  assert.deepEqual(
    NAMES.filter((name) => !sent.includes(name)),
    ['isPinned', 'pinnedIcon', 'pinnedLabel', 'breadcrumbsCss']
  );
});

test('what does not apply is not kept', () => {
  const form = writeForm({ ...readForm(saved), allowScripts: true, isPinned: false, parentId: 5, breadcrumbsCss: 'x' });

  assert.deepEqual([form.allowScripts, form.pinnedIcon, form.breadcrumbsCss], [false, null, null]);
});
