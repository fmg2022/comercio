<?php

use App\Models\Cart;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component {
    public Cart $cart;
    public bool $isEmpty = false;
    public array $quantities = [];

    public function mount()
    {
        $this->refreshCart();
    }

    #[On('cart-updated')]
    public function refreshCart()
    {
        $this->cart = auth()->user()->cart->load('products.brand');
        $this->isEmpty = $this->cart->products->isEmpty();
        foreach ($this->cart->products as $item) {
            $this->quantities[$item->id] = $item->pivot->quantity;
        }
    }

    public function removeProduct(int $productId)
    {
        $this->cart->products()->detach($productId);
        $this->refreshCart();
        $this->dispatch('cart-updated');
    }

    public function updatedQuantities($quantity, $productId): void
    {
        $this->updateQuantity((int) $productId, $quantity);
    }

    private function updateQuantity(int $productId, $quantity): void
    {
        $product = $this->cart->products()->whereKey($productId)->firstOrFail();

        if ($product->stock < 1) {
            $this->addError("quantity.{$productId}", 'Este producto no tiene stock disponible.');
            return;
        }

        Validator::make(
            ['quantity' => $quantity],
            ['quantity' => ['required', 'integer', 'min:1', "max:{$product->stock}"]],
            [
                'quantity.min' => 'La cantidad mínima es 1.',
                'quantity.max' => "La cantidad máxima disponible es {$product->stock}.",
            ],
        )->validate();
        $this->cart->products()->updateExistingPivot($productId, [
            'quantity' => $quantity,
        ]);
        $this->refreshCart();
        $this->dispatch('cart-updated');
    }
};
?>

<div @class([
    'h-full min-h-0 flex flex-col',
    'items-center justify-center' => $this->isEmpty,
])>
  @if ($this->isEmpty)
    <div class="flex flex-1 flex-col items-center justify-center py-12 text-center">
      <x-icons.cart class="size-12 text-gray-400" />
      <h3 class="mt-4 text-base font-semibold text-gray-900">
        Tu carrito está vacío
      </h3>
      <p class="mt-2 text-sm text-gray-500">
        Agregá productos para comenzar tu compra.
      </p>
      <form method="dialog">
        <button type="submit"
          class="mt-6 inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 cursor-pointer">
          Seguir comprando
        </button>
      </form>
    </div>
  @else
    <h2 class="mt-4 px-4 pb-4 shrink-0 text-lg font-medium text-gray-900 border-b border-gray-200">
      <livewire:_partials.cart-qty :startText="'Mi carrito ('" :endText="' producto/s)'" />
    </h2>
    <div class="grow overflow-y-auto px-4 py-6">
      <ul role="list" class="-my-6 divide-y divide-gray-200">
        @foreach ($this->cart->products as $product)
          <li wire:key="{{ $product->id }}" class="flex py-6 gap-4">
            <div class="size-26 shrink-0 overflow-hidden rounded-md border border-gray-200">
              <img src="{{ asset('images/products/' . $product->image) }}" alt="{{ $product->description }}"
                class="size-full object-cover" />
            </div>
            <div class="flex flex-1 flex-col">
              <div>
                <div class="flex justify-between gap-4 text-base font-medium text-gray-900">
                  <div>
                    <a href="{{ route('product.show', $product->id) }}"
                      class="block underline-offset-1 hover:underline">{{ $product->name }}</a>
                    <p class=" text-sm text-gray-500">{{ $product->brand->name }}</p>
                  </div>
                  <div @class([
                      'text-slate-800',
                      'flex flex-col items-start justify-center' =>
                          floatval($product->pivot->discount) != 0,
                  ])>
                    <x-_partials.showPriceDiscount :item="$product" />
                  </div>
                </div>
              </div>
              <div class="flex flex-1 items-end justify-between text-sm">
                <div class="flex flex-col gap-1">
                  <label for="quantity-{{ $product->id }}" class="pt-2.5 text-xs text-gray-500">
                    Cantidad
                  </label>
                  <div class="relative">
                    <input id="quantity-{{ $product->id }}" type="number" min="1" max="{{ $product->stock }}"
                      value="{{ $product->pivot->quantity }}"
                      wire:model.live.debounce.250ms="quantities.{{ $product->id }}" wire:loading.attr="disabled"
                      wire:target="quantities.{{ $product->id }}" @disabled($product->stock < 1)
                      class="w-20 rounded-md border border-gray-300 px-2 py-1 text-sm text-gray-900 outline-0 focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-100" />
                    <div wire:loading wire:target="quantities.{{ $product->id }}" wire:loading.flex
                      class="absolute inset-0 z-10 items-center justify-center bg-slate-300 opacity-60"
                      aria-hidden="true">
                      <x-icons.animate.spinner class="size-4" />
                    </div>
                  </div>
                  @error("quantities.{$product->id}")
                    <span class="text-xs text-red-600">{{ $message }}</span>
                  @enderror
                </div>
                <button wire:click="removeProduct({{ $product->id }})" wire:loading.attr="disabled"
                  class="font-medium">
                  <span wire:loading.remove wire:target="removeProduct({{ $product->id }})"
                    class="text-indigo-600 hover:text-indigo-500 cursor-pointer">
                    <x-icons.trash class="size-6" />
                  </span>
                  <span wire:loading wire:target="removeProduct({{ $product->id }})"
                    class="text-xs text-gray-600 cursor-not-allowed">
                    Quitando...
                  </span>
                </button>
              </div>
            </div>
          </li>
        @endforeach
      </ul>
    </div>
    <div class="mt-auto shrink-0 border-t border-gray-200 px-4 py-6 sm:px-6">
      <livewire:_partials.subtotal />
      <div class="mt-6">
        <a href="{{ route('cart.index') }}"
          class="flex items-center justify-center rounded-md bg-indigo-600 px-6 py-3 text-base font-medium text-white shadow-xs hover:bg-indigo-700 transition-colors"
          wire:navigate>
          Ver carrito
        </a>
      </div>
      <div class="mt-6 flex justify-center gap-1 text-sm text-gray-500">
        <span>o</span>
        <form method="dialog">
          <button type="submit"
            class="font-medium text-indigo-600 hover:text-indigo-500 underline-offset-4 hover:underline cursor-pointer">
            Seguir comprando
            <span aria-hidden="true">&rarr;</span>
          </button>
        </form>
      </div>
    </div>
  @endif
</div>
