<div class="container py-4">
    <div class="mb-3">
        <x-page-header :title="$category->name" :subtitle="$category->description ?: null">
            <x-slot:breadcrumb>
                <li class="breadcrumb-item">
                    <a href="{{ route('tenant.home', ['tenant' => $tenant->slug]) }}">Início</a>
                </li>
                <li class="breadcrumb-item active" aria-current="page">{{ $category->name }}</li>
            </x-slot:breadcrumb>
        </x-page-header>
    </div>

    @if (count($products ?? []) === 0)
        <x-empty-state message="Nenhum produto disponível nesta categoria." />
    @else
        <div class="row g-3">
            @foreach($products as $product)
                <div class="col-12 col-md-6 col-lg-4">
                    @include('livewire.tenant.partials.catalog-card', [
                        'href' => route('tenant.product.show', ['tenant' => $tenant->slug, 'productSlug' => $product['slug'], 'categoria' => $category->slug]),
                        'product' => $product,
                    ])
                </div>
            @endforeach
        </div>
    @endif
</div>
