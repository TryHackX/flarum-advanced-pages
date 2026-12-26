// Run with `npm test` (Node's built-in test runner, no extra dependencies).
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { composeSlug, lastSegment, slugify } from '../src/common/slug.js';

test('letters of many languages become a readable address', () => {
  assert.equal(slugify('Zasady społeczności: żółć i Łódź'), 'zasady-spolecznosci-zolc-i-lodz');
  assert.equal(slugify('Größe & Maße'), 'grosse-masse');
  assert.equal(slugify('Ærø, œuvre, Đà Nẵng'), 'aero-oeuvre-da-nang');
  assert.equal(slugify('Правила форума'), 'pravila-foruma');
  assert.equal(slugify('  C++ / 2026!  '), 'c-2026');
});

test('a title that cannot be written with a to z gives an empty address', () => {
  assert.equal(slugify('论坛规则'), '');
  assert.equal(slugify(''), '');
  assert.equal(slugify(undefined), '');
});

test('the address of a page below another one', () => {
  assert.equal(composeSlug('docs', 'start'), 'docs/start');
  assert.equal(composeSlug('', 'start'), 'start');
  assert.equal(composeSlug('docs', ''), '');
  assert.equal(lastSegment('docs/guides/start'), 'start');
  assert.equal(lastSegment('start'), 'start');
  assert.equal(lastSegment(''), '');
});
