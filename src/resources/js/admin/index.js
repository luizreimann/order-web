// Comportamento do layout do painel (layouts/tenant-admin.blade.php), antes um <script> inline.
// admin.js também é carregado pelo login do admin (sem sidebar): só inicia onde há o shell.
import { initTheme } from './theme';
import { bindTooltips } from './tooltips';
import { initStoreStatus } from './store-status';
import { showToast } from './toast';
import { initLivewireUi } from '../livewire-ui';

window.__toastReady = (detail) => {
    if (!detail || typeof detail.message !== 'string' || detail.message === '') {
        return;
    }

    showToast(detail.message, detail.type || 'success');
};

(window.__toastQueue || []).splice(0).forEach((detail) => window.__toastReady(detail));

if (document.querySelector('.admin-shell')) {
    initTheme();
    bindTooltips();
    initStoreStatus();
    initLivewireUi();
}
