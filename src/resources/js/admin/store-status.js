// Abrir/fechar a loja: POST em data-store-status-url (rota tenant.admin.toggle-store-status,
// resposta { success, paused }). O botão é a ação do Dashboard (storeStatusBtn), não da sidebar.
import { showToast } from './toast';
import { setTooltipTitle } from './tooltips';

function render(trigger, paused) {
    const btn = document.getElementById('storeStatusBtn');
    const icon = document.getElementById('storeStatusIcon');
    if (!btn || !icon) return;

    icon.classList.remove('fa-lock', 'fa-lock-open');
    icon.classList.add(paused ? 'fa-lock' : 'fa-lock-open');
    setTooltipTitle(btn, paused ? trigger.dataset.labelPaused : trigger.dataset.labelOpen);
}

async function toggleStoreStatus(trigger) {
    try {
        const response = await fetch(trigger.dataset.storeStatusUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
        });
        const data = await response.json();

        if (data.success) {
            render(trigger, data.paused);
            showToast(
                data.paused ? 'A loja aparece fechada.' : 'A loja aparece aberta.',
                data.paused ? 'warning' : 'success',
            );
        }
    } catch (error) {
        console.error('Error:', error);
        showToast('Erro ao alterar status da loja', 'danger');
    }
}

export function initStoreStatus() {
    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-store-status-toggle]');
        if (trigger) toggleStoreStatus(trigger);
    });
}
