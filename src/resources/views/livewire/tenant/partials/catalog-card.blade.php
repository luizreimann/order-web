{{-- Card da vitrine e da categoria: foto, nome e preço em cor de texto. --}}
<a class="text-decoration-none text-body d-block h-100" href="{{ $href }}">
    <x-card flush full>
        @if($product['image_url'])
            <img src="{{ $product['image_url'] }}" class="card-img-top h-180 object-fit-cover" alt="{{ $product['name'] }}">
        @else
            <div class="bg-body-tertiary card-img-top d-flex align-items-center justify-content-center h-180">
                <i class="fa-solid fa-image text-muted"></i>
            </div>
        @endif

        <div class="card-body">
            <div class="fw-semibold">{{ $product['name'] }}</div>
            <div class="text-body">R$ {{ number_format($product['price_cents'] / 100, 2, ',', '.') }}</div>
            @if($product['out_of_stock'])
                <span class="badge text-bg-secondary mt-2">Esgotado</span>
            @endif
        </div>
    </x-card>
</a>
