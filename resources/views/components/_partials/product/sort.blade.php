@props(['sorts'])
<div>
  <button type="button" onclick="document.getElementById('product-sort-dialog').showModal()"
    class="w-full py-3 flex items-center justify-center gap-3 rounded-lg transition hover:bg-slate-800/10 cursor-pointer"
    aria-haspopup="dialog" aria-controls="product-sort-dialog">
    <span class="font-semibold">Ordenar: </span>
    {{ $this->selectedSort }}
  </button>

  <dialog id="product-sort-dialog" x-data @click.self="$el.close()" @close="$el.returnValue = ''"
    class="m-auto w-[calc(100%-2rem)] max-w-sm overflow-hidden rounded-2xl bg-white p-0 text-slate-800 shadow-2xl opacity-0 translate-y-3 scale-95 transition-[opacity,transform,display,overlay] duration-200 ease-out transition-discrete open:opacity-100 open:translate-y-0 open:scale-100 starting:open:opacity-0 starting:open:translate-y-3 starting:open:scale-95 backdrop:bg-slate-950/60 backdrop:backdrop-blur-sm backdrop:transition-[background-color,backdrop-filter] backdrop:duration-200">
    <div class="overflow-hidden rounded-2xl">
      <header class="flex items-center justify-between bg-sky-950 px-5 py-4 text-white">
        <div>
          <h2 id="products-sort-title" class="text-lg font-semibold">
            Ordenar productos
          </h2>
          <p class="mt-1 text-sm text-sky-200">
            Seleccioná cómo querés ver los productos
          </p>
        </div>
        <button type="button" @click="open = false" aria-label="Cerrar ordenamiento"
          class="rounded-lg p-2 transition hover:bg-white/10">
          <x-icons.x />
        </button>
      </header>
      <div class="max-h-72 overflow-y-auto p-3">
        @foreach ($sorts as $sort)
          <label wire:key="product-sort-{{ md5($sort) }}"
            class="flex cursor-pointer items-center gap-3 rounded-xl px-4 py-3 transition hover:bg-sky-50 has-checked:bg-sky-100 has-checked:text-sky-900">
            <input type="radio" name="product-sort" value="{{ $sort }}" wire:model.live="selectedSort"
              @change="open = false" class="size-4 accent-sky-700">
            <span class="text-sm font-medium">{{ $sort }}</span>
            @if ($this->selectedSort === $sort)
              <span class="ms-auto text-xs font-semibold text-sky-700">
                Actual
              </span>
            @endif
          </label>
        @endforeach
      </div>
      <footer class="border-t border-slate-100 bg-slate-50 px-5 py-3">
        <p class="text-center text-xs text-slate-500">
          El orden se aplica automáticamente
        </p>
      </footer>
    </div>
  </dialog>
</div>
