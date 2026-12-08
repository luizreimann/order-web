<div>
    @if($bannerUrl)
        <div class="container py-4">
            <img src="{{ $bannerUrl }}" alt="{{ $tenant->name }}" class="img-fluid rounded shadow-sm w-100 banner-home">
        </div>
    @endif

    <div class="container py-4">
        @if($aboutText)
            <section class="mb-5">
                <h2 class="mb-3">Sobre</h2>
                <div class="pre-line">{{ $aboutText }}</div>
            </section>
        @endif

        @if (count($showcases ?? []) === 0)
            <x-empty-state message="Nenhum produto disponível no momento." />
        @else
            @foreach($showcases as $showcase)
                <section class="mb-5">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h2 class="h5 mb-0">{{ $showcase['name'] }}</h2>
                        @if($showcase['type'] === 'category' && $showcase['category_slug'])
                            <x-btn variant="link" size="sm" class="text-decoration-none"
                                   :href="route('tenant.category.show', ['tenant' => $tenant->slug, 'categorySlug' => $showcase['category_slug']])">
                                Ver mais <i class="fa-solid fa-arrow-right ms-1"></i>
                            </x-btn>
                        @endif
                    </div>

                    @if(($showcase['display_mode'] ?? 'list') === 'carousel')
                        <div class="splide showcase-carousel" id="showcase-{{ $showcase['id'] }}">
                            <div class="splide__track">
                                <ul class="splide__list">
                                    @foreach($showcase['products'] as $product)
                                        <li class="splide__slide">
                                            @include('livewire.tenant.partials.catalog-card', [
                                                'href' => route('tenant.product.show', ['tenant' => $tenant->slug, 'productSlug' => $product['slug']]),
                                                'product' => $product,
                                            ])
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @else
                        <div class="row g-3">
                            @foreach($showcase['products'] as $product)
                                <div class="col-12 col-md-6 col-lg-4">
                                    @include('livewire.tenant.partials.catalog-card', [
                                        'href' => route('tenant.product.show', ['tenant' => $tenant->slug, 'productSlug' => $product['slug']]),
                                        'product' => $product,
                                    ])
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            @endforeach
        @endif
    </div>
</div>
