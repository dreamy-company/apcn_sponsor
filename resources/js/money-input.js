/**
 * IDR money input: shows "1.086.000.000" while the Livewire property holds
 * the plain number "1086000000". Whole rupiah by default; an optional
 * decimal part is typed after a comma ("1.000,50" → "1000.50") so stored
 * DECIMAL(15,2) values never lose their cents.
 *
 * Unlike maryUI's money mode, digits are never shifted into "cents":
 * typing 1086000000 means Rp 1.086.000.000.
 */

const THOUSANDS = /\B(?=(\d{3})+(?!\d))/g;

/** Group an integer digit string with dots: "1086000000" → "1.086.000.000". */
function group(digits) {
    const trimmed = digits.replace(/^0+(?=\d)/, '');

    return trimmed.replace(THOUSANDS, '.');
}

/**
 * Canonical value (Livewire / database: "1086000000.00", 1086000000, "")
 * → display string ("1.086.000.000"). A zero fraction is hidden.
 */
export function formatCanonical(value) {
    if (value === null || value === undefined || value === '') {
        return '';
    }

    const [int = '', frac = ''] = String(value).split('.');
    const digits = int.replace(/\D/g, '');

    if (digits === '') {
        return '';
    }

    const cents = frac.replace(/\D/g, '').slice(0, 2);

    return /^0*$/.test(cents) ? group(digits) : `${group(digits)},${cents}`;
}

/**
 * What the user typed ("1.086.000.000", "1086000000", "1.000,5") →
 * { display, canonical }. Dots are separators; a comma starts the decimals
 * (max 2 digits). Anything else is ignored.
 */
export function parseTyped(text) {
    const raw = String(text ?? '');
    const commaAt = raw.indexOf(',');
    const intPart = (commaAt === -1 ? raw : raw.slice(0, commaAt)).replace(/\D/g, '');
    const fracPart = commaAt === -1 ? '' : raw.slice(commaAt + 1).replace(/\D/g, '').slice(0, 2);

    if (intPart === '' && commaAt === -1) {
        return { display: '', canonical: '' };
    }

    const int = intPart === '' ? '0' : intPart;
    const display = group(int) + (commaAt === -1 ? '' : `,${fracPart}`);
    const canonical = fracPart === '' ? int.replace(/^0+(?=\d)/, '') : `${int.replace(/^0+(?=\d)/, '')}.${fracPart}`;

    return { display, canonical };
}

/** True when two canonical values denote the same amount ("1000" vs "1000.00"). */
export function sameAmount(a, b) {
    const blankA = a === null || a === undefined || a === '';
    const blankB = b === null || b === undefined || b === '';

    if (blankA || blankB) {
        return blankA === blankB;
    }

    return Number(a) === Number(b);
}

/** Digits (and comma) to the right of the caret — kept stable across reformatting. */
function significantAfter(text, caret) {
    return text.slice(caret).replace(/[^\d,]/g, '').length;
}

function caretFor(text, significantRight) {
    let seen = 0;

    for (let i = text.length; i > 0; i--) {
        if (seen === significantRight) {
            return i;
        }

        if (/[\d,]/.test(text[i - 1])) {
            seen++;
        }
    }

    return seen === significantRight ? 0 : text.length;
}

/** Pause after the last keystroke before a live input syncs to the server. */
export const LIVE_DEBOUNCE_MS = 350;

/**
 * Alpine component: x-data="moneyInput('finalPrice', false)".
 * Binds to the Livewire property via $wire (deferred unless `live`; a live
 * input syncs once typing pauses, not on every keystroke).
 */
export function moneyInput(model, live = false) {
    let timer = null;

    return {
        display: '',

        destroy() {
            clearTimeout(timer);
        },

        init() {
            this.display = formatCanonical(this.$wire.$get(model));

            // Server-side changes (e.g. price prefilled from a package).
            this.$wire.$watch(model, (value) => {
                if (!sameAmount(parseTyped(this.display).canonical, value)) {
                    this.display = formatCanonical(value);
                }
            });
        },

        onInput(event) {
            const input = event.target;
            const keepRight = significantAfter(input.value, input.selectionStart ?? input.value.length);
            const { display, canonical } = parseTyped(input.value);

            this.display = display;
            input.value = display;

            const caret = caretFor(display, keepRight);
            input.setSelectionRange(caret, caret);

            if (sameAmount(canonical, this.$wire.$get(model))) {
                return;
            }

            // Always update the client-side value (included in the next request).
            this.$wire.$set(model, canonical, false);

            if (live) {
                clearTimeout(timer);
                timer = setTimeout(() => this.$wire.$commit(), LIVE_DEBOUNCE_MS);
            }
        },
    };
}

if (typeof document !== 'undefined') {
    document.addEventListener('alpine:init', () => {
        window.Alpine.data('moneyInput', moneyInput);
    });
}
