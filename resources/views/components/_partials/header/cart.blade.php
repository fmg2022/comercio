@props(['cart' => null])

<div x-data>
  <button type="button" @click="$refs.cartDialog.showModal()" aria-label="Abrir carrito de compras" aria-haspopup="dialog"
    aria-controls="aside-cart"
    class="w-full p-3 flex items-center justify-center gap-3 rounded-lg hover:bg-white/10 cursor-pointer sm:py-2 sm:gap-1">
    <x-icons.cart class="size-6" />
    <span class="sm:hidden">Mi carrito</span>
    @if ($cart)
      <livewire:_partials.cart-qty :startText="'('" :endText="')'" />
    @endif
  </button>
  <dialog id="aside-cart" x-ref="cartDialog" @click.self="$refs.cartDialog.close()"
    class="fixed inset-0 m-0 size-full max-h-none max-w-none overflow-hidden bg-transparent backdrop:bg-black/30 backdrop:opacity-0 transition-[display,overlay,translate] duration-[400ms,1s] transition-discrete backdrop:transition-opacity backdrop:duration-400 open:backdrop:opacity-100 translate-x-full open:translate-x-0 starting:open:translate-x-full">
    <div class="absolute inset-y-0 right-0 w-full max-w-md">
      <div class="relative h-full flex flex-col overflow-y-auto bg-white shadow-xl">
        <form method="dialog" class="absolute right-2 top-2">
          <button type="submit" aria-label="Cerrar carrito"
            class="size-10 flex items-center justify-center rounded-md text-gray-400 hover:text-gray-600 hover:bg-gray-100 cursor-pointer">
            <x-icons.x />
          </button>
        </form>
        @auth
          <livewire:_partials.header.cart-content />
        @else
          <div class="flex-1 flex flex-col items-center justify-center gap-4 px-6 text-center">
            <x-icons.cart class="size-16 text-gray-300" />
            <h2 class="text-xl font-semibold text-gray-800">
              Inicia sesión para ver tu carrito
            </h2>
            <p class="text-sm text-gray-500">
              Accede a tu cuenta para consultar tus productos.
            </p>
            <div class="flex flex-col w-full max-w-xs gap-3">
              <button type="button"
                @click="document.getElementById('aside-cart').close(); $dispatch('login-modal-open');"
                class="px-6 py-3 rounded-md bg-indigo-600 font-medium text-center text-white hover:bg-indigo-700 cursor-pointer">
                Iniciar sesión
              </button>
              <a href="{{ route('register') }}"
                class="px-6 py-3 rounded-md border border-gray-300 font-medium text-gray-700 hover:bg-gray-50 text-center"
                wire:navigate>
                Registrarse
              </a>
            </div>
          </div>
        @endauth
      </div>
    </div>
  </dialog>
</div>
