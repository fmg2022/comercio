@props(['categories', 'offers'])

<div x-data>
  <button type="button" @click="$refs.categoriesDialog.showModal()" aria-haspopup="dialog"
    aria-controls="categories-sidebar"
    class="w-full p-3 flex items-center justify-center gap-3 rounded-lg hover:bg-cyan-800/50 cursor-pointer sm:py-2">
    <span class="font-semibold">Categorías</span>
    <x-icons.arrowBottom class="size-5" />
  </button>

  <dialog id="categories-sidebar" x-ref="categoriesDialog" @categories-close.window="$refs.categoriesDialog.close()"
    @click.self="$refs.categoriesDialog.close()"
    class="fixed inset-0 m-0 size-full max-h-none max-w-none overflow-hidden bg-transparent backdrop:bg-black/30 backdrop:opacity-0 open:backdrop:opacity-100 -translate-x-full open:translate-x-0 transition-[opacity,display,overlay,translate] duration-[400ms,1s] ease-out transition-discrete">
    <aside class="absolute inset-y-0 left-0 w-full max-w-md flex flex-col bg-sky-950 text-white shadow-xl">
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
                        class="block text-lg hover:text-sky-400" @click="$dispatch('categories-close')" wire:navigate>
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
  </dialog>

  @push('styles-app')
    <style>
      #categories-sidebar {
        transition:
          opacity 300ms ease-out,
          display 300ms allow-discrete,
          overlay 300ms allow-discrete;
      }

      @starting-style {
        #categories-sidebar[open] {
          opacity: 0;
        }

        #categories-sidebar[open] aside {
          transform: translateX(-100%);
        }
      }
    </style>
  @endpush
