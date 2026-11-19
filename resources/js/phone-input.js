/**
 * Phone field: only digits (and one leading "+") can be typed or pasted.
 * Pasting "+62 812-3456-7890" inserts "+6281234567890". The server
 * normalizes and validates again (App\Support\ContactInfo).
 */

/**
 * Keep only what may be inserted at this position.
 *
 * @param {string} text      typed or pasted text
 * @param {boolean} atStart  the insertion starts at position 0
 * @param {boolean} hasPlus  the rest of the value already holds a "+"
 */
export function cleanPhoneInsertion(text, atStart, hasPlus) {
    const raw = String(text ?? '');
    const plus = atStart && !hasPlus && raw.trimStart().startsWith('+') ? '+' : '';

    return plus + raw.replace(/\D/g, '');
}

/** Alpine component: x-data="phoneInput" on a wrapper around the <input>. */
export function phoneInput() {
    return {
        onBeforeInput(event) {
            // Deletions, undo, composition etc. pass through untouched.
            if (!['insertText', 'insertFromPaste', 'insertFromDrop', 'insertReplacementText'].includes(event.inputType)) {
                return;
            }

            const input = event.target;
            const data = event.data ?? event.dataTransfer?.getData('text') ?? '';
            const start = input.selectionStart ?? input.value.length;
            const end = input.selectionEnd ?? start;
            const rest = input.value.slice(0, start) + input.value.slice(end);
            const clean = cleanPhoneInsertion(data, start === 0, rest.includes('+'));

            if (clean === data) {
                return;
            }

            event.preventDefault();

            if (clean !== '') {
                input.setRangeText(clean, start, end, 'end');
                // Let wire:model see the cleaned value.
                input.dispatchEvent(new Event('input', { bubbles: true }));
            }
        },
    };
}

if (typeof document !== 'undefined' && !window.__apcnPhoneInputRegistered) {
    window.__apcnPhoneInputRegistered = true;

    document.addEventListener('alpine:init', () => {
        window.Alpine.data('phoneInput', phoneInput);
    });
}
