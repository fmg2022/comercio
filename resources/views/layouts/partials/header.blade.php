@php
  $user = auth()->user();
  $cart = $user?->cart;
@endphp
<input type="checkbox" id="toggle-cart" class="hidden peer/cart" />

<header class="sticky top-0 left-0 z-30 text-slate-200 bg-[oklch(0.33_0.09_253.09)] border-b-4 border-cyan-700/30">
  <div class="w-full max-w-7xl px-3 py-2 mx-auto flex items-center justify-between md:px-6 xl:gap-5">
    <div class="flex items-center flex-wrap gap-3 py-3 px-2">
      <a href="{{ route('home') }}" class="flex flex-wrap gap-2 items-center">
        <img src="{{ asset('images/logo/logo.jpg') }}" alt="{{ config('app.name', 'Comercio') }}" width="40"
          height="40" class="rounded-md">
        <span class="font-semibold text-lg">{{ config('app.name', 'Comercio') }}</span>
      </a>
    </div>
    <input type="checkbox" id="toggle-nav" class="hidden peer/nav" />
    <nav aria-expanded="true"
      class="fixed z-10 -top-full left-0 hidden p-3 bg-sky-950 peer-checked/nav:block peer-checked/nav:h-screen peer-checked/nav:w-full peer-checked/nav:top-0 peer-checked/nav:sm:h-auto peer-checked/nav:sm:w-auto sm:p-0 sm:sticky sm:top-0 sm:z-0 sm:block sm:grow sm:bg-transparent sm:dark:bg-transparent">
      <label for="toggle-nav"
        class="absolute top-2 right-2 p-2 hover:text-blue-200 hover:bg-white/10 rounded-md cursor-pointer sm:hidden">
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 512 512">
          <path
            d="M437.5 386.6L306.9 256l130.6-130.6c14.1-14.1 14.1-36.8 0-50.9-14.1-14.1-36.8-14.1-50.9 0L256 205.1 125.4 74.5c-14.1-14.1-36.8-14.1-50.9 0-14.1 14.1-14.1 36.8 0 50.9L205.1 256 74.5 386.6c-14.1 14.1-14.1 36.8 0 50.9 14.1 14.1 36.8 14.1 50.9 0L256 306.9l130.6 130.6c14.1 14.1 36.8 14.1 50.9 0 14-14.1 14-36.9 0-50.9z"
            fill="currentColor" />
        </svg>
      </label>
      <ul
        class="h-full flex flex-col items-center justify-center gap-4 text-lg sm:flex-row sm:justify-between sm:gap-2 sm:text-base">
        <li class="w-full rounded-lg sm:w-max">
          <x-_partials.header.categories :categories="$categories" :offers="$offers" />
        </li>
        <li
          class="flex items-center justify-center rounded-lg lg:grow hover:bg-white/10 has-checked:bg-white/10 lg:hover:bg-transparent lg:has-checked:bg-transparent">
          <input type="checkbox" id="search-toggle" class="hidden peer/search">
          <label for="search-toggle" class="hidden p-3 cursor-pointer sm:inline-block md:hidden">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 16 16">
              <g fill="currentColor">
                <path
                  d="M13 6.5a6.47 6.47 0 0 1-1.258 3.844q.06.044.115.098l3.85 3.85a1 1 0 0 1-1.414 1.415l-3.85-3.85a1 1 0 0 1-.1-.115h.002A6.5 6.5 0 1 1 13 6.5M6.5 12a5.5 5.5 0 1 0 0-11a5.5 5.5 0 0 0 0 11" />
              </g>
            </svg>
          </label>
          <div
            class="-top-20 right-[10dvw] bg-sky-950 sm:absolute sm:w-[73dvw] sm:py-3 sm:bg-[oklch(0.33_0.09_253.09)] sm:rounded-b-lg md:static md:max-w-60 md:p-0 lg:max-w-sm peer-checked/search:sm:top-14 transition-all duration-300">
            <livewire:_partials.product-search />
          </div>
        </li>
        @if (!Route::is('cart.index'))
          <li class="w-full rounded-lg hover:bg-white/10 sm:w-max">
            <button onclick="openModal('aside-cart')"
              class="w-full p-3 flex items-center justify-center gap-3 sm:py-2 sm:gap-1 cursor-pointer">
              <x-icons.cart class="size-6" />
              <span class="sm:hidden">Mi carrito</span>
              @if ($cart)
                <livewire:_partials.cart-qty :startText="'('" :endText="')'" />
              @endif
            </button>
          </li>
        @endif
        <li class="relative w-full rounded-lg hover:bg-white/10 has-checked:bg-white/10 sm:w-max">
          <input type="checkbox" id="toggle-perf" class="peer/perfil hidden" />
          <label for="toggle-perf" class="inline-block w-full p-3 cursor-pointer sm:py-2">
            <div class="flex items-center justify-center gap-3">
              <x-icons.user class="size-6" />
              <span class="sm:hidden lg:inline">
                @auth
                  {{ strtoupper(substr($user->surname ?? '', 0, 1) . substr($user->name ?? '', 0, 1)) }}
                @else
                  Mi Cuenta
                @endauth
              </span>
            </div>
          </label>
          <div
            class="absolute -top-16 left-1/2 -translate-x-1/2 invisible w-1/2 h-max px-3 py-4 flex flex-col opacity-0 rounded-lg text-center bg-cyan-800 divide-y divide-cyan-700 peer-checked/perfil:visible peer-checked/perfil:opacity-100 peer-checked/perfil:top-16 sm:left-full sm:-translate-x-full sm:w-max transition-all duration-300">
            @if (Route::has('login'))
              @auth
                <a href="{{ route('dashboard.index') }}" class="p-2 hover:text-violet-400">
                  Panel de usuario</a>
                <form action="{{ route('logout') }}" method="post">
                  @csrf
                  <button type="submit" class="p-2 cursor-pointer hover:text-violet-400">Desconectarse</button>
                </form>
              @else
                <a href="{{ route('login') }}" class="p-2 hover:text-violet-400">Iniciar Sesión</a>
                <a href="{{ route('register') }}" class="p-2 hover:text-violet-400">Registrarse</a>
              @endauth
            @endif
          </div>
        </li>
      </ul>
    </nav>
    <label for="toggle-nav" class="p-2 cursor-pointer sm:hidden">
      <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 15 15">
        <path fill="currentColor" fill-rule="evenodd"
          d="M1.5 3a.5.5 0 0 0 0 1h12a.5.5 0 0 0 0-1zM1 7.5a.5.5 0 0 1 .5-.5h12a.5.5 0 0 1 0 1h-12a.5.5 0 0 1-.5-.5m0 4a.5.5 0 0 1 .5-.5h12a.5.5 0 0 1 0 1h-12a.5.5 0 0 1-.5-.5"
          clip-rule="evenodd" />
      </svg>
    </label>
  </div>
</header>

@if (!Route::is('cart.index'))
  <!-- carrito -->
  <dialog id="aside-cart"
    class="group fixed inset-0 size-auto max-h-none max-w-none overflow-hidden bg-transparent translate-x-full backdrop:bg-black/30 backdrop:opacity-0 transition-[display,overlay,translate] duration-[400ms,1s] transition-discrete backdrop:transition-opacity backdrop:duration-400 open:translate-x-0 open:backdrop:opacity-100 starting:open:translate-x-full starting:open:backdrop:opacity-0"
    closedby="any">
    <div tabindex="0" class="absolute right-0 size-full max-w-md focus:outline-none">
      <div @class([
          'h-full flex flex-col overflow-y-auto bg-white shadow-xl',
          'items-center justify-center gap-3' => !$cart,
      ])>
        @if ($cart)
          <div class="relative flex-1 overflow-y-auto px-4 py-6 sm:px-6">
            <h2 class="text-lg font-medium text-gray-900">
              <livewire:_partials.cart-qty :startText="'Mi carrito ('" :endText="' producto/s)'" />
            </h2>
            <form method="dialog" class="absolute right-2 top-2 size-12 flex items-center">
              <button type="submit" class="p-1 text-gray-400 hover:text-gray-500 cursor-pointer">
                <x-icons.x />
              </button>
            </form>
            <livewire:lists.cart-list />
          </div>

          <div class="border-t border-gray-200 px-4 py-6 sm:px-6">
            <livewire:_partials.subtotal />
            <div class="mt-6">
              <a href="{{ route('cart.index') }}"
                class="flex items-center justify-center rounded-md border border-transparent bg-indigo-600 px-6 py-3 text-base font-medium text-white shadow-xs hover:bg-indigo-700">
                Ver Carrito</a>
            </div>
            <div class="mt-6 flex justify-center gap-1 text-sm text-gray-500">
              <span>o</span>
              <form method="dialog">
                <button type="submit"
                  class="font-medium text-indigo-600 hover:text-indigo-500 underline-offset-4 hover:underline transition-all duration-100">
                  Continue Comprando
                  <span aria-hidden="true"> &rarr;</span>
                </button>
              </form>
            </div>
          </div>
        @else
          <p class="font-bold text-2xl">
            <x-buttons.link href="{{ route('login') }}"
              class="font-medium text-indigo-600 hover:text-indigo-500">Inicia Sesión</x-buttons.link>
            <span>para ver el carrito</span>
          </p>
          <p>Aún no tienes cuenta?
            <x-buttons.link href="{{ route('register') }}"
              class="font-medium text-indigo-600 hover:text-indigo-500">Registrarse</x-buttons.link>
          </p>
        @endif
      </div>
    </div>
  </dialog>
@endif
