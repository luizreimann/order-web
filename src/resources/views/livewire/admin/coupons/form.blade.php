<div class="vstack gap-3">
    <x-page-header :title="$couponModel ? 'Editar cupom' : 'Novo cupom'" :subtitle="$tenant->name">
        <x-slot:breadcrumb>
            <li class="breadcrumb-item"><a href="{{ route('tenant.admin.coupons.index', ['tenant' => $tenant->slug]) }}">Cupons</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $couponModel ? $code : 'Novo' }}</li>
        </x-slot:breadcrumb>
        <x-slot:actions>
            @if ($couponModel)
                @can('delete', $couponModel)
                    <x-btn variant="danger" outline
                           wire:click="delete"
                           wire:confirm="Tem certeza que deseja excluir este cupom?">
                        <x-slot:icon><i class="fa-solid fa-trash"></i></x-slot:icon>
                        Excluir
                    </x-btn>
                @endcan
            @endif
        </x-slot:actions>
    </x-page-header>

    <x-card>
        <form wire:submit.prevent="save" class="row g-3">
            <div class="col-md-8">
                <x-form-field name="code" label="Código" required
                              help="Letras e números, até 32 caracteres. Gravado em maiúsculas."
                              wire:model.defer="code" />
            </div>

            <div class="col-md-4 d-flex align-items-end">
                <x-btn type="button" variant="secondary" outline wire:click="generateCode" loading="generateCode">
                    Gerar código
                </x-btn>
            </div>

            <div class="col-12">
                <x-form-field type="textarea" name="description" label="Descrição" rows="3" help="Opcional, até 200 caracteres. Só a loja vê, na lista e aqui." wire:model.defer="description">{{ $description }}</x-form-field>
            </div>

            <div class="col-md-4">
                <x-form-select name="status" label="Status" required wire:model.defer="status">
                    @foreach ($statuses as $statusOption)
                        <option value="{{ $statusOption->value }}">{{ $statusOption->label() }}</option>
                    @endforeach
                </x-form-select>
            </div>

            <div class="col-md-4">
                <x-form-select name="discount_type" label="Tipo de desconto" required wire:model.live="discount_type">
                    @foreach ($discountTypes as $typeOption)
                        <option value="{{ $typeOption->value }}">{{ $typeOption->label() }}</option>
                    @endforeach
                </x-form-select>
            </div>

            <div class="col-md-4">
                <x-form-field name="discount_value"
                              :label="$discount_type === 'fixed' ? 'Valor (R$)' : 'Valor (%)'"
                              :placeholder="$discount_type === 'fixed' ? '15,00' : '10,5'"
                              help="Pode ficar vazio só quando o frete grátis está ligado."
                              wire:model.defer="discount_value" />
            </div>

            <div class="col-md-4">
                <x-form-check name="free_shipping" label="Frete grátis"
                              help="Pode acompanhar o desconto. Sozinho, o valor fica vazio."
                              wire:model.live="free_shipping" />
            </div>

            <div class="col-md-4">
                <x-form-check name="individual_use" label="Uso individual"
                              help="Não combina com outro cupom."
                              wire:model.defer="individual_use" />
            </div>

            <div class="col-md-4">
                <x-form-check name="exclude_sale_items" label="Excluir itens em oferta"
                              help="O cupom inteiro deixa de valer se o carrinho tiver item em oferta."
                              wire:model.defer="exclude_sale_items" />
            </div>

            <div class="col-md-4">
                <x-form-field type="date" name="expires_on" label="Data de expiração"
                              help="Opcional. Vale até o fim desse dia. Sem data, não vence por tempo."
                              wire:model.defer="expires_on" />
            </div>

            <div class="col-md-4">
                <x-form-field name="minimum_subtotal" label="Gasto mínimo (R$)"
                              placeholder="0,00"
                              help="Opcional. Olha o subtotal dos produtos, antes do cupom e sem a taxa."
                              wire:model.defer="minimum_subtotal" />
            </div>

            <div class="col-md-4">
                <x-form-field name="maximum_subtotal" label="Gasto máximo (R$)"
                              placeholder="0,00"
                              help="Opcional. Com os dois preenchidos, o mínimo não pode passar do máximo."
                              wire:model.defer="maximum_subtotal" />
            </div>

            <div class="col-md-6">
                <x-form-field type="number" name="usage_limit" label="Limite de uso do cupom" min="1"
                              help="Opcional. Vazio não limita. Zero não grava."
                              wire:model.defer="usage_limit" />
            </div>

            <div class="col-md-6">
                <x-form-field type="number" name="usage_limit_per_customer" label="Limite de uso por cliente" min="1"
                              help="Opcional. Vazio não limita. Zero não grava."
                              wire:model.defer="usage_limit_per_customer" />
            </div>

            <div class="col-12">
                <x-form-field type="group" name="product_ids" label="Produtos válidos"
                              help="Opcional. Vazio, o cupom olha todos os itens.">
                    @if ($products->isEmpty())
                        <x-empty-state message="Nenhum produto cadastrado.">
                            Crie um em <a href="{{ route('tenant.admin.products.index', ['tenant' => $tenant->slug]) }}">Produtos</a>.
                        </x-empty-state>
                    @else
                        <div class="border rounded p-3 mh-300 overflow-y-auto">
                            @foreach ($products as $product)
                                <x-form-check name="product_ids"
                                              :id="'product_'.$product->id"
                                              :value="$product->id"
                                              :label="$product->name"
                                              :validates="false"
                                              wire:model.defer="product_ids" />
                            @endforeach
                        </div>
                    @endif
                </x-form-field>
            </div>

            <div class="col-12">
                <x-form-field type="group" name="category_ids" label="Categorias válidas"
                              help="Opcional. Com produtos e categorias, entra item que seja um dos produtos ou de uma das categorias.">
                    @if ($categories->isEmpty())
                        <x-empty-state message="Nenhuma categoria cadastrada.">
                            Crie uma em <a href="{{ route('tenant.admin.categories.index', ['tenant' => $tenant->slug]) }}">Categorias</a>.
                        </x-empty-state>
                    @else
                        <div class="row g-2">
                            @foreach ($categories as $category)
                                <div class="col-md-6">
                                    <x-form-check name="category_ids"
                                                  :id="'category_'.$category->id"
                                                  :value="$category->id"
                                                  :label="$category->name"
                                                  :validates="false"
                                                  wire:model.defer="category_ids" />
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-form-field>
            </div>

            <div class="col-12">
                <x-form-field type="textarea" name="phonesText" label="Telefones válidos" rows="4"
                              help="Opcional. Um telefone com DDD por linha. Duas grafias do mesmo número viram uma. Vazio não restringe."
                              wire:model.defer="phonesText" />
            </div>

            <div class="col-12">
                <x-btn type="submit" loading="save">Salvar</x-btn>
            </div>
        </form>
    </x-card>
</div>
