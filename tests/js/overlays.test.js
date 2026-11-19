// Run with: npm run test:js  (Node's built-in test runner, no dependencies)
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { createScrollLock, nextIndex, overlay, typeaheadIndex } from '../../resources/js/overlays.js';

test('scroll lock is reference-counted for nested overlays', () => {
    const root = { style: { overflow: 'auto' } };
    const lock = createScrollLock(root);

    lock.lock();
    lock.lock();
    assert.equal(root.style.overflow, 'hidden');

    lock.unlock();
    assert.equal(root.style.overflow, 'hidden', 'still locked while the outer overlay is open');

    lock.unlock();
    assert.equal(root.style.overflow, 'auto', 'restores the original value');

    lock.unlock();
    assert.equal(lock.count, 0, 'extra unlocks never go negative');
});

test('scroll lock reset releases everything', () => {
    const root = { style: { overflow: '' } };
    const lock = createScrollLock(root);

    lock.lock();
    lock.lock();
    lock.reset();

    assert.equal(root.style.overflow, '');
    assert.equal(lock.count, 0);
});

test('menu navigation wraps and starts from either end', () => {
    assert.equal(nextIndex(3, 0, 1), 1);
    assert.equal(nextIndex(3, 2, 1), 0);
    assert.equal(nextIndex(3, 0, -1), 2);
    assert.equal(nextIndex(3, -1, 1), 0);
    assert.equal(nextIndex(3, -1, -1), 2);
    assert.equal(nextIndex(0, 0, 1), -1);
});

test('typeahead jumps to the next matching label and cycles', () => {
    const labels = ['  Edit', 'Export', 'Delete', 'Download'];

    assert.equal(typeaheadIndex(labels, -1, 'e'), 0);
    assert.equal(typeaheadIndex(labels, 0, 'E'), 1);
    assert.equal(typeaheadIndex(labels, 1, 'e'), 0);
    assert.equal(typeaheadIndex(labels, 2, 'd'), 3);
    assert.equal(typeaheadIndex(labels, 0, 'x'), -1);
    assert.equal(typeaheadIndex(labels, 0, ' '), -1);
});

test('overlay events only open the overlay with a matching id', () => {
    const dialog = overlay({ id: 'delete-deal' });

    dialog.handleOpen({ detail: { id: 'other' } });
    assert.equal(dialog.open, false);

    dialog.handleOpen({ detail: { id: 'delete-deal' } });
    assert.equal(dialog.open, true);

    dialog.handleClose({ detail: { id: 'other' } });
    assert.equal(dialog.open, true);

    dialog.handleClose({ detail: {} });
    assert.equal(dialog.open, false, 'close-overlay without an id closes every overlay');
});

test('escape and backdrop respect their settings', () => {
    let prevented = 0;
    const cancel = { preventDefault: () => prevented++ };

    const strict = overlay({ open: true, backdrop: 'static', escape: false });
    strict.onCancel(cancel);
    strict.onBackdrop();
    assert.equal(strict.open, true);
    assert.equal(prevented, 1, 'the native cancel is always prevented so state stays in sync');

    const loose = overlay({ open: true });
    loose.onCancel(cancel);
    assert.equal(loose.open, false);

    loose.open = true;
    loose.onBackdrop();
    assert.equal(loose.open, false);
});
