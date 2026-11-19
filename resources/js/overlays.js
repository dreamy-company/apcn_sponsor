/**
 * Client-side behaviour for <x-ui.modal>, <x-ui.drawer> and <x-ui.dropdown>.
 *
 * Alpine only handles what the browser cannot: open state, focus, scroll lock
 * and keyboard navigation. Server state flows in through wire:model
 * (entangled) or the window events `open-overlay` / `close-overlay`
 * ({ id }) that a Livewire component sends with
 * `$this->dispatch('open-overlay', id: 'delete-deal')`.
 *
 * All listeners are bound through Alpine (`@open-overlay.window`, `@cancel`…),
 * so they are removed with the component; nothing is added to `document` per
 * instance, and Livewire morphs or wire:navigate cannot stack duplicates.
 */

/**
 * Reference-counted page scroll lock: nested overlays (a modal opened from a
 * drawer) keep the page locked until the last one closes.
 */
export function createScrollLock(root) {
    let count = 0;
    let previous = '';

    return {
        lock() {
            if (count++ === 0) {
                previous = root.style.overflow;
                root.style.overflow = 'hidden';
            }
        },
        unlock() {
            if (count === 0) {
                return;
            }

            if (--count === 0) {
                root.style.overflow = previous;
            }
        },
        reset() {
            if (count > 0) {
                count = 0;
                root.style.overflow = previous;
            }
        },
        get count() {
            return count;
        },
    };
}

/** Next index in a list of `count` items, wrapping around; -1 when empty. */
export function nextIndex(count, current, step) {
    if (count <= 0) {
        return -1;
    }

    if (current < 0) {
        return step > 0 ? 0 : count - 1;
    }

    return (((current + step) % count) + count) % count;
}

/** Index of the next label starting with `char` after `current` (typeahead); -1 if none. */
export function typeaheadIndex(labels, current, char) {
    const needle = String(char).toLowerCase();

    if (needle.trim() === '' || labels.length === 0) {
        return -1;
    }

    for (let offset = 1; offset <= labels.length; offset++) {
        const index = (current + offset + labels.length) % labels.length;

        if (String(labels[index]).trim().toLowerCase().startsWith(needle)) {
            return index;
        }
    }

    return -1;
}

const FOCUSABLE = [
    'a[href]',
    'button:not([disabled])',
    'input:not([disabled]):not([type="hidden"])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
].join(',');

let scrollLock = null;

function pageScrollLock() {
    scrollLock ??= createScrollLock(document.documentElement);

    return scrollLock;
}

/**
 * Alpine component for a native <dialog> (modal or drawer).
 *
 *   x-data="overlay({ id: 'x', open: $wire.entangle('showX'), backdrop: 'close', escape: true })"
 */
export function overlay({ id = null, open = false, backdrop = 'close', escape = true } = {}) {
    return {
        id,
        open,
        backdrop,
        escape,
        locked: false,
        returnFocus: null,

        init() {
            this.$watch('open', (value) => (value ? this.reveal() : this.conceal()));

            if (this.open) {
                this.reveal();
            }
        },

        destroy() {
            this.release();
        },

        show() {
            this.open = true;
        },

        close() {
            this.open = false;
        },

        // Window events: `$dispatch('open-overlay', { id })` or Livewire dispatch().
        handleOpen(event) {
            if (this.id !== null && event.detail?.id === this.id) {
                this.show();
            }
        },

        handleClose(event) {
            const target = event.detail?.id;

            if (target === undefined || target === null || target === this.id) {
                this.close();
            }
        },

        // Native Escape: always cancel the browser's own close so `open` stays
        // the single source of truth, then close only if Escape is allowed.
        onCancel(event) {
            event.preventDefault();

            if (this.escape) {
                this.close();
            }
        },

        // The dialog closed some other way (form[method=dialog], the browser
        // ignoring a repeated cancel): keep state and scroll lock in sync.
        onNativeClose() {
            this.release();

            if (this.open) {
                this.open = false;
            }
        },

        onBackdrop() {
            if (this.backdrop === 'close') {
                this.close();
            }
        },

        reveal() {
            const dialog = this.$root;

            if (!dialog.isConnected || dialog.open) {
                return;
            }

            const active = document.activeElement;
            this.returnFocus = active instanceof HTMLElement && !dialog.contains(active) ? active : null;

            dialog.showModal();

            if (!this.locked) {
                pageScrollLock().lock();
                this.locked = true;
            }

            this.$nextTick(() => this.focusInitial());
            dialog.dispatchEvent(new CustomEvent('overlay-opened', { bubbles: true, detail: { id: this.id } }));
        },

        conceal() {
            const dialog = this.$root;

            if (dialog.open) {
                dialog.close();
            }

            this.release();

            // Livewire may have removed the trigger while the dialog was open.
            if (this.returnFocus?.isConnected) {
                this.returnFocus.focus({ preventScroll: true });
            }

            this.returnFocus = null;
            dialog.dispatchEvent(new CustomEvent('overlay-closed', { bubbles: true, detail: { id: this.id } }));
        },

        release() {
            if (this.locked) {
                pageScrollLock().unlock();
                this.locked = false;
            }
        },

        // [autofocus] / [data-autofocus] wins, then the first field or button
        // in the body, then the panel itself (never the close button, so a
        // stray Enter cannot dismiss a confirmation).
        focusInitial() {
            const panel = this.$refs.panel;

            if (!panel) {
                return;
            }

            const preferred = panel.querySelector('[autofocus], [data-autofocus]');
            const body = this.$refs.body ?? panel;
            const first = [...body.querySelectorAll(FOCUSABLE)].find((el) => el.offsetParent !== null);

            (preferred ?? first ?? panel).focus({ preventScroll: true });
        },
    };
}

/**
 * Alpine component for a daisyUI dropdown menu (WAI-ARIA menu button).
 *
 *   x-data="dropdownMenu()"
 */
export function dropdownMenu() {
    return {
        open: false,
        activeIndex: -1,

        items() {
            return [...this.$refs.menu.querySelectorAll('[role="menuitem"]:not([aria-disabled="true"])')];
        },

        // Enter/Space reach here as a click with detail 0 (keyboard): move
        // focus into the menu; a mouse click keeps focus on the trigger.
        toggle(event = null) {
            if (this.open) {
                this.close(false);
            } else {
                this.openMenu(event?.detail === 0 ? 'first' : null);
            }
        },

        // focus: 'first' | 'last' | null (mouse: keep focus on the trigger).
        openMenu(focus = 'first') {
            this.open = true;
            this.activeIndex = -1;

            if (focus !== null) {
                this.$nextTick(() => this.focusAt(focus === 'last' ? this.items().length - 1 : 0));
            }
        },

        close(restoreFocus = true) {
            if (!this.open) {
                return;
            }

            this.open = false;
            this.activeIndex = -1;

            if (restoreFocus) {
                this.$refs.trigger?.focus({ preventScroll: true });
            }
        },

        focusAt(index) {
            const items = this.items();

            if (index < 0 || index >= items.length) {
                return;
            }

            this.activeIndex = index;
            items[index].focus({ preventScroll: true });
        },

        move(step) {
            const items = this.items();
            const current = items.indexOf(document.activeElement);

            this.focusAt(nextIndex(items.length, current, step));
        },

        onTriggerKeydown(event) {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                this.openMenu('first');
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                this.openMenu('last');
            }
        },

        onMenuKeydown(event) {
            const items = this.items();

            switch (event.key) {
                case 'ArrowDown':
                    event.preventDefault();
                    this.move(1);
                    break;
                case 'ArrowUp':
                    event.preventDefault();
                    this.move(-1);
                    break;
                case 'Home':
                    event.preventDefault();
                    this.focusAt(0);
                    break;
                case 'End':
                    event.preventDefault();
                    this.focusAt(items.length - 1);
                    break;
                case 'Tab':
                    this.close(false);
                    break;
                case ' ':
                    // Links only activate on Enter natively.
                    if (document.activeElement?.tagName === 'A') {
                        event.preventDefault();
                        document.activeElement.click();
                    }
                    break;
                default:
                    if (event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
                        const labels = items.map((item) => item.textContent ?? '');
                        const index = typeaheadIndex(labels, items.indexOf(document.activeElement), event.key);

                        if (index !== -1) {
                            this.focusAt(index);
                        }
                    }
            }
        },

        // Escape inside an open menu must not also close a surrounding dialog.
        onEscape(event) {
            if (!this.open) {
                return;
            }

            event.preventDefault();
            event.stopPropagation();
            this.close(true);
        },

        onItemClick(event) {
            const item = event.target.closest('[role="menuitem"]');

            if (!item) {
                return;
            }

            if (item.getAttribute('aria-disabled') === 'true') {
                event.preventDefault();
                event.stopImmediatePropagation();

                return;
            }

            if (!item.hasAttribute('data-keep-open')) {
                this.close(true);
            }
        },
    };
}

if (typeof document !== 'undefined' && !window.__apcnOverlaysRegistered) {
    window.__apcnOverlaysRegistered = true;

    document.addEventListener('alpine:init', () => {
        window.Alpine.data('overlay', overlay);
        window.Alpine.data('dropdownMenu', dropdownMenu);
    });

    // wire:navigate swaps the body; a lock left by an overlay that is torn
    // down with the old page must not freeze the next one.
    document.addEventListener('livewire:navigating', () => scrollLock?.reset());
}
