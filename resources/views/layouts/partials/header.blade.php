@php
  $user = auth()->user();
  $cart = $user?->cart;
@endphp

<header class="sticky top-0 left-0 z-30 text-slate-200 bg-[oklch(0.33_0.09_253.09)] border-b-4 border-cyan-700/30">
  <div class="w-full max-w-7xl px-3 py-2 mx-auto flex items-center justify-between md:px-6 xl:gap-5">
    <div class="flex items-center flex-wrap gap-3 py-3 px-2">
      <a href="{{ route('home') }}/" class="flex flex-wrap gap-2 items-center" wire:navigate>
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
            <x-_partials.header.cart :cart="$cart" />
          </li>
        @endif
        @guest
          <li class="w-full rounded-lg hover:bg-white/10 sm:w-max">
            <x-_partials.header.login-modal />
          </li>
        @else
          @php
            $user = auth()->user();
            $initials = mb_substr($user->surname ?? '', 0, 1) . mb_substr($user->name ?? '', 0, 1);
          @endphp
          <li x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false"
            class="relative w-full rounded-lg hover:bg-white/10 sm:w-max">
            <button type="button" @click="open = !open" :aria-expanded="open" aria-haspopup="true"
              class="w-full p-3 flex items-center justify-center gap-3 cursor-pointer sm:py-2">
              <x-icons.user class="size-6" />
              <span>{{ $initials }}</span>
              <x-icons.arrowBottom ::class="{ 'rotate-180': open }" class="size-4 transition-transform duration-200" />
            </button>

            <div x-cloak x-show="open" x-transition:enter="transition ease-out duration-200"
              x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
              x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0"
              x-transition:leave-end="opacity-0 -translate-y-2"
              class="absolute top-full left-1/2 z-30 mt-2 w-52 -translate-x-1/2 overflow-hidden rounded-lg bg-cyan-800 shadow-lg divide-y divide-cyan-700 sm:left-auto sm:right-0 sm:translate-x-0">
              <a href="{{ route('dashboard.index') }}"
                class="block px-4 py-3 text-center hover:bg-cyan-700 hover:text-white transition-colors" wire:navigate>
                Panel de usuario
              </a>
              <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit"
                  class="w-full px-4 py-3 text-center cursor-pointer
                 hover:bg-cyan-700 hover:text-white transition-colors">
                  Desconectarse
                </button>
              </form>
            </div>
          </li>
        @endguest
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
<div x-data="{ navigating: false }" x-on:livewire:navigate.window="navigating = true"
  x-on:livewire:navigated.window="navigating = false" x-cloak x-show="navigating"
  x-transition:enter="transition-opacity ease-out duration-200" x-transition:enter-start="opacity-0"
  x-transition:enter-end="opacity-100" x-transition:leave="transition-opacity ease-in duration-150"
  x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
  class="fixed inset-0 z-100 flex items-center justify-center bg-white/70 backdrop-blur-sm" role="status"
  aria-live="polite" aria-label="Cargando página">
  <div class="flex flex-col items-center gap-3">
    <x-icons.animate.spinner class="size-12 text-sky-700" />
    <span class="text-sm font-semibold text-slate-700">
      Cargando...
    </span>
  </div>
</div>
