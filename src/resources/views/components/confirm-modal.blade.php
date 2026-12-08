{{--
    Confirmação da plataforma no lugar do confirm() do navegador.
    Os botões continuam com wire:confirm. O JS está em resources/js/livewire-ui.js.
--}}
<div id="confirmModal" class="confirm-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="confirmModalTitle">
    <div class="confirm-modal-backdrop" data-confirm-backdrop></div>
    <div class="confirm-modal-dialog">
        <div class="confirm-modal-card">
            <h2 id="confirmModalTitle" class="h5 mb-3">Confirmar</h2>
            <p class="mb-4" data-confirm-message></p>
            <div class="d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-secondary" data-confirm-cancel>Cancelar</button>
                <button type="button" class="btn btn-danger" data-confirm-accept>Confirmar</button>
            </div>
        </div>
    </div>
</div>
