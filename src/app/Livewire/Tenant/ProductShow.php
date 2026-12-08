<?php

namespace App\Livewire\Tenant;

use App\Exceptions\CartStockLimitException;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Services\CartService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class ProductShow extends Component
{
    public Tenant $tenant;

    public Product $product;

    public int $qty = 1;

    /**
     * Slug da categoria de onde a pessoa veio. Só o link da página da categoria
     * manda esta query. A home e o endereço direto não mandam. Não é campo do cliente.
     */
    #[Locked]
    public ?string $categoria = null;

    public function mount(Tenant $tenant, string $productSlug): void
    {
        $this->tenant = $tenant;

        $this->product = Product::query()
            ->forTenant($tenant->id)
            ->active()
            ->where('slug', $productSlug)
            ->firstOrFail();

        $from = request()->query('categoria');
        $this->categoria = is_string($from) && $from !== '' ? $from : null;
    }

    public function addToCart(CartService $cart): void
    {
        $this->resetErrorBag();

        // Limite de estoque (considerando o que já está no carrinho) e produto ativo são
        // regras do CartService, lidas do banco agora (não do snapshot desta página).
        try {
            $cart->add($this->tenant, $this->product->id, (int) $this->qty);
        } catch (CartStockLimitException $e) {
            $this->addError('qty', $e->getMessage());

            return;
        }

        session()->flash('status', 'Adicionado ao carrinho!');

        $this->redirectRoute('tenant.cart', ['tenant' => $this->tenant->slug]);
    }

    public function render()
    {
        return view('livewire.tenant.product-show', [
            'originCategory' => $this->originCategory(),
            'imageUrl' => $this->product->imageUrl(),
            'priceLabel' => 'R$ '.number_format($this->product->price_cents / 100, 2, ',', '.'),
            'outOfStock' => $this->product->isOutOfStock(),
            'availableQuantity' => $this->product->availableQuantity(),
        ])->title($this->product->name);
    }

    /**
     * Categoria do meio do caminho. Só existe se a query nomeia uma categoria
     * ativa desta loja à qual o produto pertence.
     */
    private function originCategory(): ?Category
    {
        if (! is_string($this->categoria) || $this->categoria === '') {
            return null;
        }

        $category = $this->product->categories()
            ->where('categories.slug', $this->categoria)
            ->where('categories.is_active', true)
            ->first();

        return $category instanceof Category ? $category : null;
    }
}
