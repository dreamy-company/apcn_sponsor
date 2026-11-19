// Run with: npm run test:js  (Node's built-in test runner, no dependencies)
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { cleanPhoneInsertion } from '../../resources/js/phone-input.js';

test('typing keeps digits only', () => {
    assert.equal(cleanPhoneInsertion('7', false, false), '7');
    assert.equal(cleanPhoneInsertion('a', false, false), '');
    assert.equal(cleanPhoneInsertion(' ', false, false), '');
    assert.equal(cleanPhoneInsertion('-', false, false), '');
});

test('a plus is allowed once, and only at the start', () => {
    assert.equal(cleanPhoneInsertion('+', true, false), '+');
    assert.equal(cleanPhoneInsertion('+', false, false), '');
    assert.equal(cleanPhoneInsertion('+', true, true), '');
});

test('pasted numbers lose their separators', () => {
    assert.equal(cleanPhoneInsertion('+62 812-3456-7890', true, false), '+6281234567890');
    assert.equal(cleanPhoneInsertion('(0812) 3456.7890', true, false), '081234567890');
    assert.equal(cleanPhoneInsertion('+62 812', false, false), '62812', 'no plus in the middle');
    assert.equal(cleanPhoneInsertion('Tel: 0812', true, false), '0812');
});
