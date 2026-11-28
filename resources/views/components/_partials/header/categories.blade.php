@props(['categories', 'offers'])

<div x-data="{ open: false }" @keydown.escape.window="open = false" @categories-close.window="open = false">
  <button type="button" @click="open = true" :aria-expanded="open" aria-controls="categories-sidebar"
    class="w-full p-3 flex items-center justify-center gap-3 cursor-pointer rounded-lg hover:bg-cyan-800/50 sm:py-2">
    <span class="font-semibold">Categorías</span>
    <x-icons.arrowBottom />
  </button>
  <div x-cloak x-show="open" x-transition.opacity.duration.300ms @click="open = false"
    class="fixed inset-0 z-40 bg-black/50" aria-hidden="true"></div>
  <aside id="categories-sidebar" x-cloak x-show="open" x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
    x-transition:leave="transition ease-in duration-300" x-transition:leave-start="translate-x-0"
    x-transition:leave-end="-translate-x-full" @click.outside="open = false"
    x-effect="document.body.classList.toggle('overflow-hidden', open)" :aria-hidden="!open" :inert="!open"
    class="fixed inset-y-0 left-0 z-50 w-full max-w-md flex flex-col bg-sky-950 text-white shadow-xl">
    <div class="shrink-0 flex items-center border-b-2 border-sky-900/40 px-3 py-4">
      <h2 class="grow text-center text-xl font-semibold">Categorías</h2>
      <button type="button" @click="open = false" aria-label="Cerrar categorías"
        class="p-2 rounded-lg hover:text-blue-200 hover:bg-white/10">
        <x-icons.x />
      </button>
    </div>
    <div class="flex-1 overflow-y-auto px-3 py-3 scrollbar-thin scrollbar-thumb-white scrollbar-track-transparent">
      <ul class="grid content-start gap-2">
        @if ($offers->isNotEmpty())
          <li x-data="{ expanded: false }" class="border-b border-white/20">
            <button type="button" @click="expanded = !expanded" :aria-expanded="expanded"
              class="w-full px-5 py-3 flex items-center justify-between text-lg rounded-lg cursor-pointer hover:bg-sky-800/50">
              <span>Ofertas</span>
              <x-icons.arrowBottom ::class="{ 'rotate-180': expanded }" class="transition-transform duration-200" />
            </button>
            <div x-cloak x-show="expanded" x-collapse>
              <ul class="px-8 py-4 mb-2 grid gap-3 bg-sky-900 rounded-lg">
                @foreach ($offers as $offer)
                  <li>
                    <x-buttons.link href="{{ route('product.index', ['offer_id' => $offer->id]) }}"
                      class="block text-lg hover:text-sky-400" @click="$dispatch('categories-close')">
                      {{ $offer->name }}
                    </x-buttons.link>
                  </li>
                @endforeach
              </ul>
            </div>
          </li>
        @endif
        @foreach ($categories as $category)
          <x-_partials.header.category-item :category="$category" />
        @endforeach
      </ul>
    </div>
  </aside>
</div>
