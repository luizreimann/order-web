// Loader do POST e modal de confirmação. Os dois layouts incluem o markup.

function whenLivewire(start) {
    if (window.Livewire) {
        start();

        return;
    }

    document.addEventListener('livewire:init', start, { once: true });
}

function requestHasAction(payload) {
    try {
        const body = typeof payload === 'string' ? JSON.parse(payload) : payload;

        return (body.components || []).some((component) =>
            (component.calls || []).some((call) => typeof call.method === 'string' && call.method !== '' && call.method !== 'openLogin'),
        );
    } catch {
        return false;
    }
}

function initRequestLoader() {
    const loader = document.getElementById('requestLoader');

    if (!loader) {
        return;
    }

    let requests = 0;
    let navigating = 0;
    let visibleSince = 0;
    const minimumMs = 700;

    const paint = () => {
        const active = requests > 0 || navigating > 0;

        if (active && !loader.classList.contains('is-active')) {
            visibleSince = Date.now();
        }

        loader.classList.toggle('is-active', active);
        loader.setAttribute('aria-hidden', active ? 'false' : 'true');
    };

    window.addEventListener('beforeunload', (event) => {
        if (requests === 0) {
            return;
        }

        event.preventDefault();
        event.returnValue = '';
    });

    whenLivewire(() => {
        window.Livewire.hook('request', ({ payload, respond, fail }) => {
            if (!requestHasAction(payload)) {
                return;
            }

            requests += 1;
            paint();

            let settled = false;
            const done = () => {
                if (settled) {
                    return;
                }

                settled = true;
                requests = Math.max(0, requests - 1);

                if (requests > 0 || navigating > 0) {
                    return;
                }

                const wait = Math.max(0, minimumMs - (Date.now() - visibleSince));
                window.setTimeout(() => {
                    if (requests === 0 && navigating === 0) {
                        paint();
                    }
                }, wait);
            };

            respond(done);
            fail(done);
        });
    });

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0) {
            return;
        }

        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        const link = event.target.closest('a[href]');

        if (!link || link.target === '_blank' || link.hasAttribute('download') || link.hasAttribute('wire:confirm')) {
            return;
        }

        const href = link.getAttribute('href');

        if (!href || href.startsWith('#') || href.startsWith('javascript:')) {
            return;
        }

        let url;

        try {
            url = new URL(link.href, window.location.href);
        } catch {
            return;
        }

        if (url.origin !== window.location.origin) {
            return;
        }

        if (url.pathname === window.location.pathname && url.search === window.location.search) {
            return;
        }

        navigating += 1;
        paint();

        window.setTimeout(() => {
            navigating = Math.max(0, navigating - 1);

            if (requests === 0 && navigating === 0) {
                paint();
            }
        }, 8000);
    }, true);
}

function initConfirmModal() {
    const root = document.getElementById('confirmModal');

    if (!root || root.dataset.bound === '1') {
        return;
    }

    root.dataset.bound = '1';

    const message = root.querySelector('[data-confirm-message]');
    const accept = root.querySelector('[data-confirm-accept]');
    const cancel = root.querySelector('[data-confirm-cancel]');
    const backdrop = root.querySelector('[data-confirm-backdrop]');
    let pending = null;

    const close = (confirmed) => {
        root.classList.remove('is-open');
        root.setAttribute('aria-hidden', 'true');
        const job = pending;
        pending = null;

        if (!job) {
            return;
        }

        if (confirmed) {
            job.yes();
        }
    };

    accept.addEventListener('click', () => close(true));
    cancel.addEventListener('click', () => close(false));
    backdrop.addEventListener('click', () => close(false));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && root.classList.contains('is-open')) {
            close(false);
        }
    });

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[wire\\:confirm]');

        if (!trigger || trigger.dataset.confirmArmed === '1') {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        event.stopImmediatePropagation();

        const text = trigger.getAttribute('wire:confirm') || 'Tem certeza?';
        message.textContent = text;
        const destructive = /exclu|remov|cancel/i.test(text);
        accept.classList.toggle('btn-danger', destructive);
        accept.classList.toggle('btn-primary', !destructive);
        root.classList.add('is-open');
        root.setAttribute('aria-hidden', 'false');
        cancel.focus();

        pending = {
            yes() {
                const previous = window.confirm;
                window.confirm = () => true;
                trigger.dataset.confirmArmed = '1';
                trigger.click();
                delete trigger.dataset.confirmArmed;
                window.confirm = previous;
            },
        };
    }, true);
}

function initLoginOpener() {
    document.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-open-login]');

        if (!opener) {
            return;
        }

        event.preventDefault();

        const modal = document.querySelector('[data-login-popup]');

        if (modal) {
            modal.classList.remove('d-none');
            modal.classList.add('show', 'd-block');
            modal.removeAttribute('aria-hidden');
        }

        const open = () => window.Livewire.dispatch('open-login');

        if (window.Livewire) {
            open();

            return;
        }

        document.addEventListener('livewire:init', open, { once: true });
    }, true);
}

export function initLivewireUi() {
    initLoginOpener();
    initRequestLoader();
    initConfirmModal();
}
