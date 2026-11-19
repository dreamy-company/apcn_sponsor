// Run with: npm run test:js  (Node's built-in test runner, no dependencies)
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { formatCanonical, parseTyped, sameAmount } from '../../resources/js/money-input.js';

test('formats stored values with dot thousands and hides a zero fraction', () => {
    assert.equal(formatCanonical('1086000000.00'), '1.086.000.000');
    assert.equal(formatCanonical(1500000), '1.500.000');
    assert.equal(formatCanonical('100.50'), '100,50');
    assert.equal(formatCanonical(''), '');
    assert.equal(formatCanonical(null), '');
});

test('typed digits are whole rupiah, never shifted into cents', () => {
    assert.deepEqual(parseTyped('1086000000'), { display: '1.086.000.000', canonical: '1086000000' });
    assert.equal(parseTyped('1.086.000.0005').canonical, '10860000005');
});

test('a comma starts at most two decimals', () => {
    assert.deepEqual(parseTyped('1.000,5'), { display: '1.000,5', canonical: '1000.5' });
    assert.equal(parseTyped('1000,567').canonical, '1000.56');
    assert.equal(parseTyped('1000,').display, '1.000,');
});

test('noise, leading zeros and clearing', () => {
    assert.equal(parseTyped('Rp 12a3').canonical, '123');
    assert.equal(parseTyped('000123').canonical, '123');
    assert.equal(parseTyped('0').canonical, '0');
    assert.deepEqual(parseTyped(''), { display: '', canonical: '' });
});

test('amount comparison ignores formatting but not blank vs zero', () => {
    assert.equal(sameAmount('1000', '1000.00'), true);
    assert.equal(sameAmount('', null), true);
    assert.equal(sameAmount('', '0'), false);
});
