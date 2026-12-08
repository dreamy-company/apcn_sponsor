/**
 * Money input: shows "1.086.000.000" (IDR) or "12,500.50" (USD) while the
 * Livewire property holds the plain number "1086000000" / "12500.50".
 * Whole units by default; an optional decimal part (max 2 digits) is typed
 * after the currency's decimal mark so stored DECIMAL(15,2) values never
 * lose their cents.
 *
 * IDR: dots group thousands, a comma starts the decimals ("1.000,50").
 * USD: commas group thousands, a dot starts the decimals ("1,000.50").
 *
 * Unlike maryUI's money mode, digits are never shifted into "cents":
 * typing 1086000000 means Rp 1.086.000.000.
 */

const THOUSANDS = /\B(?=(\d{3})+(?!\d))/g;

/** Separators per currency (amounts are never converted, only displayed). */
export const SEPARATORS = {
    IDR: { group: '.', decimal: ',' },
    USD: { group: ',', decimal: '.' },
};

function separatorsFor(currency) {
    return SEPARATORS[currency] ?? SEPARATORS.IDR;
}

/** Group an integer digit string: "1086000000" → "1.086.000.000". */
function group(digits, sep = SEPARATORS.IDR) {
    const trimmed = digits.replace(/^0+(?=\d)/, '');

    return trimmed.replace(THOUSANDS, sep.group);
}

/**
 * Canonical value (Livewire / database: "1086000000.00", 1086000000, "")
 * → display string ("1.086.000.000"). A zero fraction is hidden.
 */
export function formatCanonical(value, currency = 'IDR') {
    const sep = separatorsFor(currency);

    if (value === null || value === undefined || value === '') {
        return '';
    }

    const [int = '', frac = ''] = String(value).split('.');
    const digits = int.replace(/\D/g, '');

    if (digits === '') {
        return '';
    }

    const cents = frac.replace(/\D/g, '').slice(0, 2);

    return /^0*$/.test(cents) ? group(digits, sep) : `${group(digits, sep)}${sep.decimal}${cents}`;
}

/**
 * What the user typed ("1.086.000.000", "1086000000", "1.000,5") →
 * { display, canonical }. Group marks are ignored; the decimal mark starts
 * the decimals (max 2 digits). Anything else is ignored.
 */
export function parseTyped(text, currency = 'IDR') {
    const sep = separatorsFor(currency);
    const raw = String(text ?? '');
    const markAt = raw.indexOf(sep.decimal);
    const intPart = (markAt === -1 ? raw : raw.slice(0, markAt)).replace(/\D/g, '');
    const fracPart = markAt === -1 ? '' : raw.slice(markAt + 1).replace(/\D/g, '').slice(0, 2);

    if (intPart === '' && markAt === -1) {
        return { display: '', canonical: '' };
    }

    const int = intPart === '' ? '0' : intPart;
    const display = group(int, sep) + (markAt === -1 ? '' : `${sep.decimal}${fracPart}`);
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

/** Digits (and the decimal mark) to the right of the caret — kept stable across reformatting. */
function significantAfter(text, caret, sep) {
    return text.slice(caret).split('').filter((c) => /\d/.test(c) || c === sep.decimal).length;
}

function caretFor(text, significantRight, sep) {
    let seen = 0;

    for (let i = text.length; i > 0; i--) {
        if (seen === significantRight) {
            return i;
        }

        const c = text[i - 1];

        if (/\d/.test(c) || c === sep.decimal) {
            seen++;
        }
    }

    return seen === significantRight ? 0 : text.length;
}

/** Pause after the last keystroke before a live input syncs to the server. */
export const LIVE_DEBOUNCE_MS = 350;

/**
 * Alpine component: x-data="moneyInput('finalPrice', false, 'IDR')".
 * Binds to the Livewire property via $wire (deferred unless `live`; a live
 * input syncs once typing pauses, not on every keystroke). `currency` may be
 * a fixed code or the name of a Livewire property holding it (prefixed "$",
 * e.g. "$currency"), so the separators follow a currency switch.
 */
export function moneyInput(model, live = false, currency = 'IDR') {
    let timer = null;

    return {
        display: '',

        currencyCode() {
            return String(currency).startsWith('$') ? this.$wire.$get(currency.slice(1)) : currency;
        },

        destroy() {
            clearTimeout(timer);
        },

        init() {
            this.display = formatCanonical(this.$wire.$get(model), this.currencyCode());

            // Server-side changes (e.g. price prefilled from a package).
            this.$wire.$watch(model, (value) => {
                if (!sameAmount(parseTyped(this.display, this.currencyCode()).canonical, value)) {
                    this.display = formatCanonical(value, this.currencyCode());
                }
            });

            if (String(currency).startsWith('$')) {
                this.$wire.$watch(currency.slice(1), () => {
                    this.display = formatCanonical(this.$wire.$get(model), this.currencyCode());
                });
            }
        },

        onInput(event) {
            const code = this.currencyCode();
            const sep = separatorsFor(code);
            const input = event.target;
            const keepRight = significantAfter(input.value, input.selectionStart ?? input.value.length, sep);
            const { display, canonical } = parseTyped(input.value, code);

            this.display = display;
            input.value = display;

            const caret = caretFor(display, keepRight, sep);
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
