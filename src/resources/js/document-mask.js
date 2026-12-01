// Formata só o input [data-document-mask]. Não decide se o CPF ou o CNPJ é válido.
const SELECTOR = '[data-document-mask]';

let hooked = false;

function digitsOnly(value) {
    return String(value ?? '').replace(/\D/g, '');
}

function digitsOf(value) {
    return digitsOnly(value).slice(0, 14);
}

function prefixCount(raw, caret) {
    return Math.min(digitsOnly(String(raw).slice(0, caret)).length, 14);
}

function formatCpf(digits) {
    let out = digits.slice(0, 3);

    if (digits.length > 3) {
        out += `.${digits.slice(3, 6)}`;
    }

    if (digits.length > 6) {
        out += `.${digits.slice(6, 9)}`;
    }

    if (digits.length > 9) {
        out += `-${digits.slice(9, 11)}`;
    }

    return out;
}

function formatCnpj(digits) {
    let out = digits.slice(0, 2);

    if (digits.length > 2) {
        out += `.${digits.slice(2, 5)}`;
    }

    if (digits.length > 5) {
        out += `.${digits.slice(5, 8)}`;
    }

    if (digits.length > 8) {
        out += `/${digits.slice(8, 12)}`;
    }

    if (digits.length > 12) {
        out += `-${digits.slice(12, 14)}`;
    }

    return out;
}

function formatDigits(digits) {
    const value = String(digits).slice(0, 14);

    if (value.length === 0) {
        return '';
    }

    if (value.length <= 11) {
        return formatCpf(value);
    }

    return formatCnpj(value);
}

function caretFor(formatted, count) {
    if (count <= 0) {
        return 0;
    }

    let seen = 0;

    for (let index = 0; index < formatted.length; index++) {
        const char = formatted[index];

        if (char >= '0' && char <= '9') {
            seen += 1;

            if (seen === count) {
                return index + 1;
            }
        }
    }

    return formatted.length;
}

function maskedInput(target) {
    if (!target || target.nodeType !== 1 || target.tagName !== 'INPUT') {
        return null;
    }

    if (!target.matches(SELECTOR)) {
        return null;
    }

    return target;
}

function write(input, formatted, caret) {
    input.dataset.documentMaskPrev = formatted;

    if (input.value !== formatted) {
        input.value = formatted;
    }

    if (document.activeElement !== input || typeof input.setSelectionRange !== 'function') {
        return;
    }

    const pos = Math.max(0, Math.min(caret, formatted.length));

    try {
        input.setSelectionRange(pos, pos);
    } catch {
        // type que não aceita seleção
    }
}

function onInput(input) {
    const raw = input.value;
    const previous = input.dataset.documentMaskPrev ?? '';

    if (raw === previous) {
        return;
    }

    let digits = digitsOf(raw);
    const caret = input.selectionStart ?? raw.length;
    let count = prefixCount(raw, caret);

    if (digits === digitsOf(previous) && raw.length < previous.length && count > 0) {
        digits = digits.slice(0, count - 1) + digits.slice(count);
        count -= 1;
    }

    const formatted = formatDigits(digits);

    write(input, formatted, caretFor(formatted, Math.min(count, digits.length)));
}

function onBeforeInput(event) {
    const input = maskedInput(event.target);

    if (!input || event.defaultPrevented) {
        return;
    }

    if (event.inputType === 'insertText' || event.inputType === 'insertCompositionText') {
        const data = event.data ?? '';

        if (data !== '' && /\D/.test(data)) {
            event.preventDefault();

            return;
        }

        const extra = digitsOnly(data).length;
        const start = input.selectionStart ?? 0;
        const end = input.selectionEnd ?? start;
        const selected = digitsOnly(input.value.slice(start, end)).length;
        const current = digitsOnly(input.value).length;

        if (extra > 0 && current - selected + extra > 14) {
            event.preventDefault();
        }

        return;
    }

    if (event.inputType !== 'deleteContentBackward' && event.inputType !== 'deleteContentForward') {
        return;
    }

    const start = input.selectionStart ?? 0;
    const end = input.selectionEnd ?? start;

    if (start !== end) {
        return;
    }

    const backward = event.inputType === 'deleteContentBackward';
    const index = backward ? start - 1 : start;
    const char = input.value[index];

    if (char === undefined || (char >= '0' && char <= '9')) {
        return;
    }

    const digits = digitsOf(input.value);
    const at = prefixCount(input.value, start);
    const removeAt = backward ? at - 1 : at;

    if (removeAt < 0 || removeAt >= digits.length) {
        return;
    }

    event.preventDefault();

    const next = digits.slice(0, removeAt) + digits.slice(removeAt + 1);
    const formatted = formatDigits(next);

    write(input, formatted, caretFor(formatted, removeAt));
    input.dispatchEvent(new Event('input', { bubbles: true }));
}

function onPaste(event) {
    const input = maskedInput(event.target);

    if (!input || !event.clipboardData) {
        return;
    }

    let text;

    try {
        text = event.clipboardData.getData('text');
    } catch {
        return;
    }

    if (typeof text !== 'string') {
        return;
    }

    event.preventDefault();

    const start = input.selectionStart ?? input.value.length;
    const end = input.selectionEnd ?? start;
    const merged = input.value.slice(0, start) + text + input.value.slice(end);
    const digits = digitsOf(merged);
    const formatted = formatDigits(digits);
    const count = prefixCount(merged, start + text.length);

    write(input, formatted, caretFor(formatted, Math.min(count, digits.length)));
    input.dispatchEvent(new Event('input', { bubbles: true }));
}

function onInputEvent(event) {
    const input = maskedInput(event.target);

    if (!input) {
        return;
    }

    onInput(input);
}

function eachMasked(root, fn) {
    if (!root || root.nodeType !== 1) {
        return;
    }

    if (root.matches(SELECTOR)) {
        fn(root);
    }

    root.querySelectorAll(SELECTOR).forEach(fn);
}

function remember(root) {
    eachMasked(root, (input) => {
        const formatted = formatDigits(digitsOf(input.value));

        if (input.value !== formatted) {
            input.value = formatted;
        }

        input.dataset.documentMaskPrev = input.value;
    });
}

function scheduleRemember(el) {
    setTimeout(() => remember(el), 0);
}

function boot() {
    remember(document);

    if (hooked || !window.Livewire) {
        return;
    }

    hooked = true;
    window.Livewire.hook('morph.updated', ({ el }) => scheduleRemember(el));
    window.Livewire.hook('morph.added', ({ el }) => scheduleRemember(el));
}

function start() {
    if (typeof document === 'undefined') {
        return;
    }

    // Capture no document: o valor já está mascarado quando o wire:model (bubble) lê.
    // O listener não depende do nó: se o Livewire recriar o input, a máscara continua.
    document.addEventListener('beforeinput', onBeforeInput, true);
    document.addEventListener('paste', onPaste, true);
    document.addEventListener('input', onInputEvent, true);
    document.addEventListener('livewire:initialized', boot);
    document.addEventListener('livewire:navigated', () => remember(document));

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => remember(document));
    } else {
        remember(document);
    }
}

start();
