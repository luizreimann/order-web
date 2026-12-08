<div class="container py-4">
    <div class="row g-4 align-items-start">
        @if($imageUrl)
            <div class="col-12 col-lg-6">
                <img src="{{ $imageUrl }}" alt="{{ $product->name }}" class="img-fluid w-100 rounded">
            </div>
        @endif

        <div @class(['col-12', 'col-lg-6' => (bool) $imageUrl, 'vstack', 'gap-3'])>
        <x-page-header :title="$product->name">
            <x-slot:breadcrumb>
                <li class="breadcrumb-item">
                    <a href="{{ route('tenant.home', ['tenant' => $tenant->slug]) }}">Início</a>
                </li>
                @if($originCategory)
                    <li class="breadcrumb-item">
                        <a href="{{ route('tenant.category.show', ['tenant' => $tenant->slug, 'categorySlug' => $originCategory->slug]) }}">{{ $originCategory->name }}</a>
                    </li>
                @endif
                <li class="breadcrumb-item active" aria-current="page">{{ $product->name }}</li>
            </x-slot:breadcrumb>
        </x-page-header>

        @if (session('status'))
            <div class="alert alert-success">
                {{ session('status') }}
            </div>
        @endif

        <div class="text-muted">{{ $priceLabel }}</div>

        @if($outOfStock)
            <span class="badge text-bg-secondary">Esgotado</span>
        @endif

        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <x-form-field type="number" name="qty" label="Quantidade" min="1"
                              wire:model.live="qty" :disabled="$outOfStock" />
            </div>

            <div class="col-md-8">
                <x-btn class="w-100" wire:click="addToCart" loading="addToCart" :disabled="$outOfStock">
                    {{ $outOfStock ? 'Esgotado' : 'Adicionar ao carrinho' }}
                </x-btn>
            </div>
        </div>

        @if($availableQuantity !== null && ! $outOfStock)
            <div class="text-muted small">{{ $availableQuantity }} unidade(s) disponível(is).</div>
        @endif

        @if($product->description)
            <div class="text-body-secondary pre-wrap">{{ $product->description }}</div>
        @endif
        </div>
    </div>
</div>
