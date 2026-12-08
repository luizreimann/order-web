<?php

namespace App\Livewire\Admin\Concerns;

use Livewire\ComponentHook;

use function Livewire\store;

/**
 * O flash de sessão do admin vira o evento `admin-toast`. O JS do painel
 * mostra o toast. A faixa verde da página não entra.
 */
class FlashesToast extends ComponentHook
{
    /** @var array<string, string> */
    private const KEYS = [
        'status' => 'success',
        'error' => 'danger',
        'warning' => 'warning',
        'status_methods' => 'success',
        'status_integrations' => 'success',
        'status_pagarme' => 'success',
    ];

    public function dehydrate($context = null): void
    {
        if (! str_starts_with($this->component::class, 'App\\Livewire\\Admin\\')) {
            return;
        }

        // O redirect leva o flash para a próxima página. Puxar aqui apagaria o toast.
        if (store($this->component)->get('redirect')) {
            return;
        }

        foreach (self::KEYS as $key => $type) {
            $message = session()->pull($key);

            if (! is_string($message) || $message === '') {
                continue;
            }

            $this->component->dispatch('admin-toast', message: $message, type: $type);
        }
    }
}
