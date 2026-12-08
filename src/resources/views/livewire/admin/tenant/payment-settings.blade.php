{{-- A barra some quando o formulário da aba está igual ao que a página abriu.
     Reordenar método é roundtrip e ainda não passou pelo save. O toast de cada
     gravação troca só a base daquela ação. Segredo fica no Alpine: texto nele
     também é mudança. O wire:ignore.self impede o morph de repor o display:none. --}}
<div class="vstack gap-3 pb-5"
     x-data="{
        mpAccessToken: '',
        mpWebhookSecret: '',
        pagarmeSecretKey: '',
        pagarmeWebhookPassword: '',
        saveBase: { methods: null, mp: null, pagarme: null }
     }"
     x-on:admin-toast.window="
        const message = ($event.detail && $event.detail.message) || '';
        if (message === 'Métodos de pagamento salvos!') saveBase.methods = null;
        if (message === 'Integrações salvas!') saveBase.mp = null;
        if (message === 'Credenciais do Pagar.me salvas!') saveBase.pagarme = null;
     ">
    <x-page-header title="Configurações de Pagamento" subtitle="Grava as formas de pagamento e as credenciais." sticky>
        @if ($activeTab === 'methods')
            <x-slot:actions style="display: none !important" wire:ignore.self
                            x-effect="const now = JSON.stringify($wire.payment_methods); if (saveBase.methods === null) saveBase.methods = now; $el.style.setProperty('display', now === saveBase.methods ? 'none' : 'flex', 'important')">
                <x-btn type="submit" form="payment-methods" loading="saveMethods">
                    <x-slot:icon><i class="fa-solid fa-save"></i></x-slot:icon>
                    Salvar Métodos
                </x-btn>
            </x-slot:actions>
        @elseif ($activeTab === 'integrations')
            @can('manageIntegrations', $tenant)
                <x-slot:actions style="display: none !important" wire:ignore.self
                                x-effect="const mpNow = JSON.stringify([$wire.mp_public_key, mpAccessToken, mpWebhookSecret]); const pgNow = JSON.stringify([$wire.pagarme_public_key, pagarmeSecretKey, pagarmeWebhookPassword]); if (saveBase.mp === null) saveBase.mp = mpNow; if (saveBase.pagarme === null) saveBase.pagarme = pgNow; const mp = mpNow !== saveBase.mp; const pg = pgNow !== saveBase.pagarme; $el.style.setProperty('display', (mp || pg) ? 'flex' : 'none', 'important'); $el.querySelector('[data-save=mp]').style.setProperty('display', mp ? 'inline-block' : 'none', 'important'); $el.querySelector('[data-save=pagarme]').style.setProperty('display', pg ? 'inline-block' : 'none', 'important')">
                    <x-btn type="submit" form="mp-credentials" loading="saveIntegrations" data-save="mp">
                        <x-slot:icon><i class="fa-solid fa-save"></i></x-slot:icon>
                        Salvar Credenciais
                    </x-btn>
                    <x-btn type="submit" form="pagarme-credentials" loading="savePagarmeIntegrations" data-save="pagarme">
                        <x-slot:icon><i class="fa-solid fa-save"></i></x-slot:icon>
                        Salvar Credenciais
                    </x-btn>
                </x-slot:actions>
            @endcan
        @endif
    </x-page-header>

    @push('scripts')
    <script>
        document.addEventListener('livewire:navigated', initSortable);
        document.addEventListener('DOMContentLoaded', initSortable);

        function initSortable() {
            document.querySelectorAll('[data-sortable]').forEach(el => {
                if (el._sortable) return;

                el._sortable = new Sortable(el, {
                    handle: '.sortable-handle',
                    animation: 150,
                    ghostClass: 'bg-body-tertiary',
                    onEnd: function(evt) {
                        const methodId = evt.item.dataset.methodId;
                        const newIndex = evt.newIndex;
                        const oldIndex = evt.oldIndex;

                        if (newIndex !== oldIndex) {
                            @this.reorderMethod(methodId, oldIndex, newIndex);
                        }
                    }
                });
            });
        }
    </script>
    @endpush

    <ul class="nav nav-tabs">
        <li class="nav-item">
            <button class="nav-link {{ $activeTab === 'methods' ? 'active' : '' }}"
                    wire:click="setTab('methods')" type="button">
                <i class="fa-solid fa-credit-card me-1"></i> Métodos de Pagamento
            </button>
        </li>
        @can('manageIntegrations', $tenant)
        <li class="nav-item">
            <button class="nav-link {{ $activeTab === 'integrations' ? 'active' : '' }}"
                    wire:click="setTab('integrations')" type="button">
                <i class="fa-solid fa-plug me-1"></i> Integrações
            </button>
        </li>
        @endcan
        <li class="nav-item">
            <button class="nav-link {{ $activeTab === 'history' ? 'active' : '' }}"
                    wire:click="setTab('history')" type="button">
                <i class="fa-solid fa-clock-rotate-left me-1"></i> Histórico
            </button>
        </li>
    </ul>

    @if($activeTab === 'methods')
        <x-card>
            <form id="payment-methods" wire:submit.prevent="saveMethods" class="vstack gap-3">
                {{-- Uma lista só. O contêiner do SortableJS é `tbody[data-sortable]` e
                     <x-data-table> não aceita atributos no <tbody>. --}}
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="w-100px">Ordem</th>
                                <th>Método</th>
                                <th class="w-100px text-center">Ativo</th>
                            </tr>
                        </thead>
                        <tbody data-sortable>
                            @foreach($this->listedMethods as $visibleIndex => $row)
                                @include('livewire.admin.tenant.partials.payment-method-row', [
                                    'method' => $row['method'],
                                    'index' => $row['index'],
                                    'visibleIndex' => $visibleIndex,
                                    'visibleCount' => count($this->listedMethods),
                                ])
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <x-card muted>
                    <div class="vstack gap-3">
                        <x-section-title>Prévia</x-section-title>
                        <div class="bg-body rounded p-3 border">
                            @forelse($this->enabledMethods as $method)
                                <div class="mb-2">
                                    <x-form-check type="radio" name="preview_method_{{ $loop->index }}" :label="$method['label']" :validates="false" disabled />
                                </div>
                            @empty
                                <x-empty-state message="Nenhum método habilitado">
                                    Habilite um método na lista.
                                </x-empty-state>
                            @endforelse
                        </div>
                    </div>
                </x-card>

            </form>
        </x-card>
    @endif

    @if($activeTab === 'integrations')
    @can('manageIntegrations', $tenant)
        <x-card>
            {{-- ARC-006: segredos write-only. Os valores digitados ficam só no estado local do Alpine e
                 viajam como PARÂMETRO da action (nunca em propriedade pública/snapshot do Livewire).
                 Os inputs de segredo usam `x-model` (atributo comum que o <x-form-field> repassa ao <input>);
                 NÃO usar `wire:model` neles. --}}
            <form id="mp-credentials"
                  x-on:submit.prevent="$wire.saveIntegrations(mpAccessToken, mpWebhookSecret).then(() => { mpAccessToken = ''; mpWebhookSecret = ''; })"
                  class="vstack gap-3">
                {{-- Badges com ícone e `danger` (falha de conexão) não cabem em <x-status-badge>. --}}
                <div class="d-flex align-items-center gap-2">
                    <x-section-title>Mercado Pago</x-section-title>
                    @if($mpConnectionStatus === 'connected')
                        <span class="badge text-bg-success">
                            <i class="fa-solid fa-check me-1"></i> Conectado
                        </span>
                    @elseif($mpConnectionStatus === 'failed')
                        <span class="badge text-bg-danger">
                            <i class="fa-solid fa-times me-1"></i> Falha na conexão
                        </span>
                    @elseif(! $this->isMercadoPagoIntegrated())
                        <span class="badge text-bg-secondary">
                            <i class="fa-solid fa-minus me-1"></i> Não configurado
                        </span>
                    @endif
                </div>

                <div class="row g-3">
                    <div class="col-lg-6">
                        <x-form-field name="mp_public_key" label="Public Key" wire:model="mp_public_key" placeholder="APP_USR-..." />
                    </div>

                    <div class="col-lg-6">
                        <x-form-field type="password" name="mp_access_token" label="Access Token"
                                      x-model="mpAccessToken" autocomplete="new-password"
                                      :placeholder="$this->mpAccessTokenMask ? 'Deixe em branco para manter o atual' : 'APP_USR-...'">
                            <x-slot:after>
                                @if($this->mpAccessTokenMask)
                                    <div class="form-text d-flex align-items-center gap-2">
                                        <span>Configurado: <code>{{ $this->mpAccessTokenMask }}</code></span>
                                        <x-btn variant="link" size="sm" class="text-danger p-0"
                                               wire:click="clearAccessToken"
                                               wire:confirm="Remover o Access Token salvo? Os pagamentos via Mercado Pago deixarão de funcionar.">
                                            Remover
                                        </x-btn>
                                    </div>
                                @endif
                            </x-slot:after>
                        </x-form-field>
                    </div>

                    <div class="col-lg-6">
                        {{-- Label com <span> estilizado: <x-form-field label> só aceita texto, então o label fica à mão. --}}
                        <label class="form-label" for="mp_webhook_secret">Webhook Secret <span class="text-muted">(opcional)</span></label>
                        <x-form-field type="password" name="mp_webhook_secret" id="mp_webhook_secret"
                                      help="Chave secreta que o Mercado Pago gera ao salvar o webhook (veja o passo a passo abaixo). Sem ela, as notificações são recusadas e a confirmação do pagamento depende só da consulta automática."
                                      x-model="mpWebhookSecret" autocomplete="new-password"
                                      :placeholder="$this->mpWebhookSecretMask ? 'Deixe em branco para manter o atual' : 'Chave secreta do webhook'">
                            <x-slot:after>
                                @if($this->mpWebhookSecretMask)
                                    <div class="form-text d-flex align-items-center gap-2">
                                        <span>Configurado: <code>{{ $this->mpWebhookSecretMask }}</code></span>
                                        <x-btn variant="link" size="sm" class="text-danger p-0"
                                               wire:click="clearWebhookSecret"
                                               wire:confirm="Remover o Webhook Secret salvo?">
                                            Remover
                                        </x-btn>
                                    </div>
                                @endif
                            </x-slot:after>
                        </x-form-field>
                    </div>
                </div>

                @if($mpConnectionStatus === 'missing_credentials')
                    <div class="alert alert-warning mb-0">
                        <i class="fa-solid fa-exclamation-triangle me-2"></i>
                        Preencha a Public Key e o Access Token (ou use o já salvo) para testar a conexão.
                    </div>
                @endif

                <div class="d-flex gap-2">
                    <x-btn variant="secondary" outline x-on:click="$wire.testMercadoPagoConnection(mpAccessToken)">
                        <x-slot:icon><i class="fa-solid fa-plug"></i></x-slot:icon>
                        Testar Conexão
                    </x-btn>
                </div>
            </form>
        </x-card>

        {{-- Webhook do Mercado Pago (API de Orders): a URL é cadastrada NO PAINEL do MP, não na cobrança. --}}
        <x-card>
            <div class="vstack gap-3">
                <x-section-title>Notificações (webhook) do Mercado Pago</x-section-title>
                <p class="text-muted mb-0">
                    O webhook avisa a loja assim que um Pix é pago ou expira. Sem ele a confirmação ainda acontece,
                    pela consulta automática da tela de pagamento, mas pode demorar mais.
                </p>

                @if($this->mpWebhookUrl)
                    <div>
                        <x-form-field name="mp_webhook_url" label="1. URL do webhook" readonly
                                      :value="$this->mpWebhookUrl"
                                      help="Copie esta URL exata." />
                    </div>
                @else
                    <div class="alert alert-warning mb-0" role="status">
                        <i class="fa-solid fa-exclamation-triangle me-2"></i>
                        <strong>Indisponível em ambiente local.</strong>
                        O Mercado Pago só entrega notificações para um endereço público com <code>https</code>.
                        Publique a loja (ou use um túnel https) e ajuste <code>APP_URL</code> para ver a URL do webhook aqui.
                    </div>
                @endif

                <ol class="mb-0 ps-3">
                    <li>No painel do Mercado Pago, abra <strong>Suas integrações</strong>, escolha a aplicação e vá em <strong>Webhooks &gt; Configurar notificações</strong>.</li>
                    <li>Na aba do modo que você usa (teste ou produção), cole a URL acima.</li>
                    <li>Em <strong>eventos</strong>, marque <strong>Order (Mercado Pago)</strong> ("Orders"). Não é o evento "Pagamentos".</li>
                    <li>Salve. O Mercado Pago gera uma <strong>chave secreta</strong>: cole-a no campo <strong>Webhook Secret</strong> acima e clique em Salvar Credenciais.</li>
                </ol>
            </div>
        </x-card>

        <x-card>
            <form id="pagarme-credentials"
                  x-on:submit.prevent="$wire.savePagarmeIntegrations(pagarmeSecretKey, pagarmeWebhookPassword).then(() => { pagarmeSecretKey = ''; pagarmeWebhookPassword = ''; })"
                  class="vstack gap-3">
                <div class="d-flex align-items-center gap-2">
                    <x-section-title>Pagar.me</x-section-title>
                    @if($pagarmeConnectionStatus === 'connected')
                        <span class="badge text-bg-success">
                            <i class="fa-solid fa-check me-1"></i> Conectado
                        </span>
                    @elseif($pagarmeConnectionStatus === 'failed')
                        <span class="badge text-bg-danger">
                            <i class="fa-solid fa-times me-1"></i> Falha na conexão
                        </span>
                    @elseif(! $this->isPagarmeIntegrated())
                        <span class="badge text-bg-secondary">
                            <i class="fa-solid fa-minus me-1"></i> Não configurado
                        </span>
                    @endif
                </div>

                <div class="row g-3">
                    <div class="col-lg-6">
                        <x-form-field name="pagarme_public_key" label="Public Key" wire:model="pagarme_public_key" placeholder="pk_..." />
                    </div>

                    <div class="col-lg-6">
                        <x-form-field type="password" name="pagarme_secret_key" label="Secret Key"
                                      x-model="pagarmeSecretKey" autocomplete="new-password"
                                      :placeholder="$this->pagarmeSecretKeyMask ? 'Deixe em branco para manter o atual' : 'sk_...'">
                            <x-slot:after>
                                @if($this->pagarmeSecretKeyMask)
                                    <div class="form-text d-flex align-items-center gap-2">
                                        <span>Configurado: <code>{{ $this->pagarmeSecretKeyMask }}</code></span>
                                        <x-btn variant="link" size="sm" class="text-danger p-0"
                                               wire:click="clearPagarmeSecretKey"
                                               wire:confirm="Remover a Secret Key salva? Os pagamentos via Pagar.me deixarão de funcionar.">
                                            Remover
                                        </x-btn>
                                    </div>
                                @endif
                            </x-slot:after>
                        </x-form-field>
                    </div>

                    <div class="col-lg-6">
                        <label class="form-label" for="pagarme_webhook_password">Senha do webhook <span class="text-muted">(opcional)</span></label>
                        <x-form-field type="password" name="pagarme_webhook_password" id="pagarme_webhook_password"
                                      help="Senha que o Pagar.me envia na autenticação do webhook (veja o passo a passo abaixo). Sem ela, as notificações são recusadas e a confirmação do pagamento depende só da consulta automática."
                                      x-model="pagarmeWebhookPassword" autocomplete="new-password"
                                      :placeholder="$this->pagarmeWebhookPasswordMask ? 'Deixe em branco para manter o atual' : 'Senha do webhook'">
                            <x-slot:after>
                                @if($this->pagarmeWebhookPasswordMask)
                                    <div class="form-text d-flex align-items-center gap-2">
                                        <span>Configurado: <code>{{ $this->pagarmeWebhookPasswordMask }}</code></span>
                                        <x-btn variant="link" size="sm" class="text-danger p-0"
                                               wire:click="clearPagarmeWebhookPassword"
                                               wire:confirm="Remover a senha do webhook salva?">
                                            Remover
                                        </x-btn>
                                    </div>
                                @endif
                            </x-slot:after>
                        </x-form-field>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <x-btn variant="secondary" outline x-on:click="$wire.testPagarmeConnection(pagarmeSecretKey)">
                        <x-slot:icon><i class="fa-solid fa-plug"></i></x-slot:icon>
                        Testar Conexão
                    </x-btn>
                </div>
            </form>
        </x-card>

        <x-card>
            <div class="vstack gap-3">
                <x-section-title>Notificações (webhook) do Pagar.me</x-section-title>
                <p class="text-muted mb-0">
                    O webhook avisa a loja quando um pagamento muda. Sem ele a confirmação ainda acontece,
                    pela consulta automática da tela de pagamento, mas pode demorar mais.
                </p>

                @if($this->pagarmeWebhookUrl)
                    <div>
                        <x-form-field name="pagarme_webhook_url" label="1. URL do webhook" readonly
                                      :value="$this->pagarmeWebhookUrl"
                                      help="Copie esta URL exata." />
                    </div>
                @else
                    <div class="alert alert-warning mb-0" role="status">
                        <i class="fa-solid fa-exclamation-triangle me-2"></i>
                        <strong>Indisponível em ambiente local.</strong>
                        O Pagar.me só entrega notificações para um endereço público com <code>https</code>.
                        Publique a loja (ou use um túnel https) e ajuste <code>APP_URL</code> para ver a URL do webhook aqui.
                    </div>
                @endif

                <ol class="mb-0 ps-3">
                    <li>No painel do Pagar.me, abra <strong>Configurações</strong> e crie o webhook.</li>
                    <li>Cole a URL acima e ligue a autenticação.</li>
                    <li>O usuário é <code>quitanda</code>. A senha é a mesma gravada no campo <strong>Senha do webhook</strong>.</li>
                    <li>Marque os eventos <code>order.paid</code>, <code>order.payment_failed</code>, <code>order.canceled</code>, <code>charge.paid</code>, <code>charge.pending</code>, <code>charge.payment_failed</code> e <code>charge.refunded</code>.</li>
                </ol>
            </div>
        </x-card>

        <x-card>
            <div class="vstack gap-3">
                <div class="d-flex align-items-center gap-2">
                    <x-section-title>Stripe</x-section-title>
                    <span class="badge text-bg-secondary">Em breve</span>
                </div>
                <p class="text-muted mb-0">Integração com Stripe estará disponível em uma próxima atualização.</p>
            </div>
        </x-card>

        <x-card>
            <div class="vstack gap-3">
                <div class="d-flex align-items-center gap-2">
                    <x-section-title>PagSeguro</x-section-title>
                    <span class="badge text-bg-secondary">Em breve</span>
                </div>
                <p class="text-muted mb-0">Integração com PagSeguro estará disponível em uma próxima atualização.</p>
            </div>
        </x-card>
    @endcan
    @endif

    @if($activeTab === 'history')
        <x-card>
            <div class="vstack gap-3">
                <x-section-title>Últimos Pagamentos</x-section-title>

                @if(count($this->recentPayments) > 0)
                    <x-data-table :columns="5">
                        <x-slot:head>
                            <th>Data</th>
                            <th>Pedido</th>
                            <th>Gateway</th>
                            <th>Valor</th>
                            <th>Status</th>
                        </x-slot:head>

                        @foreach($this->recentPayments as $payment)
                            <tr>
                                <td class="text-muted small">
                                    {{ \Carbon\Carbon::parse($payment['created_at'])->format('d/m/Y H:i') }}
                                </td>
                                <td>
                                    @if(isset($payment['order']))
                                        <a href="{{ route('tenant.admin.orders.show', ['tenant' => $tenant->slug, 'orderId' => $payment['order_id']]) }}" class="text-decoration-none">
                                            #{{ $payment['order']['number'] ?? '-' }}
                                        </a>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    {{-- Tag de provedor (não é status de domínio): `primary` não é aceito por <x-status-badge>. --}}
                                    <span class="badge text-bg-primary">{{ ucfirst($payment['gateway']) }}</span>
                                </td>
                                <td>
                                    R$ {{ number_format($payment['amount_cents'] / 100, 2, ',', '.') }}
                                </td>
                                <td>
                                    @php
                                        // status BRUTO do gateway; valor desconhecido cai no fallback neutro.
                                        $gatewayStatus = \App\Enums\GatewayPaymentStatus::tryFrom((string) $payment['status']);
                                    @endphp
                                    @if($gatewayStatus)
                                        <x-status-badge :status="$gatewayStatus" />
                                    @else
                                        <span class="badge text-bg-secondary">{{ $payment['status'] }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </x-data-table>
                @else
                    <x-empty-state message="Nenhum pagamento registrado ainda." />
                @endif
            </div>
        </x-card>
    @endif
</div>
