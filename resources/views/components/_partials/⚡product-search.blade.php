<?php

use App\Models\{Brand, Category, Product};
use Livewire\Component;

new class extends Component {
    public string $query = '';
    public array $suggestions = [
        'products' => [],
        'categories' => [],
        'brands' => [],
    ];
    public bool $hasSuggestions = false;

    public function search(): void
    {
        $term = trim($this->query);
        if ($term === '') {
            return;
        }

        $this->redirectRoute('product.index', ['query' => $term], navigate: true);
    }

    public function searchSuggestion(string $name): void
    {
        $this->query = $name;
        $this->search();
    }

    public function updatedQuery(string $value): void
    {
        $term = trim($value);

        if (mb_strlen($term) < 2) {
            $this->clearSuggestions();
            return;
        }

        $search = "%{$term}%";
        $this->suggestions = [
            'products' => Product::query()
                ->where('name', 'like', $search)
                ->orderBy('name')
                ->limit(4)
                ->get(['id', 'name'])
                ->toArray(),

            'categories' => Category::query()
                ->where('name', 'like', $search)
                ->orderBy('name')
                ->limit(4)
                ->get(['id', 'name'])
                ->toArray(),

            'brands' => Brand::query()
                ->where('name', 'like', $search)
                ->orderBy('name')
                ->limit(4)
                ->get(['id', 'name'])
                ->toArray(),
        ];

        $this->hasSuggestions = true;
    }

    public function clearSuggestions(): void
    {
        $this->suggestions = [
            'products' => [],
            'categories' => [],
            'brands' => [],
        ];

        $this->hasSuggestions = false;
    }
};
?>

<div x-data="{ open: @entangle('hasSuggestions') }" @click.outside="open = false; $wire.clearSuggestions()"
  @keydown.escape.window="open = false; $wire.clearSuggestions()" class="relative w-full">
  <form method="GET" action="{{ route('product.index') }}" id="product-search-form"
    class="p-3 flex items-center justify-center sm:p-0">
    <div class="relative w-full">
      <label for="product-search" class="sr-only">Buscar productos</label>
      <input id="product-search" type="search" name="query" placeholder="Buscar productos, categorías o marcas..."
        autocomplete="off" wire:model.live.debounce.300ms="query" wire:keydown.escape="$set('query', '')"
        class="w-full rounded-l-xl border border-white/10 bg-white/10 py-3 pl-4 pr-3 text-sm text-white outline-none transition-all duration-200 placeholder:text-slate-400 focus:border-cyan-400 focus:bg-white/15 focus:ring-2 focus:ring-cyan-400/20">
    </div>
    <button type="submit" aria-label="Buscar"
      class="relative flex shrink-0 items-center justify-center rounded-r-xl bg-emerald-600 px-4 py-3 text-white transition-colors duration-200 hover:bg-emerald-500 overflow-hidden">
      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 16 16" fill="currentColor">
        <path
          d="M13 6.5a6.47 6.47 0 0 1-1.258 3.844 q.06.044.115.098l3.85 3.85a1 1 0 0 1-1.414 1.415l-3.85-3.85a1 1 0 0 1-.1-.115h.002A6.5 6.5 0 1 1 13 6.5M6.5 12a5.5 5.5 0 1 0 0-11 a5.5 5.5 0 0 0 0 11" />
      </svg>
      <div wire:loading.delay wire:target="query" class="absolute inset-0 z-10 px-4 py-3 bg-black/50 rounded-r-xl">
        <x-icons.animate.spinner class="size-5 text-white" />
      </div>
    </button>
  </form>
  <div x-show="open" x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0 -translate-y-2 scale-95"
    x-transition:enter-end="opacity-100 translate-y-0 scale-100" x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100 translate-y-0 scale-100"
    x-transition:leave-end="opacity-0 -translate-y-2 scale-95" x-cloak wire:key="search-suggestions"
    class="absolute left-0 right-0 top-full z-50 mt-2 max-h-96 overflow-y-auto rounded-xl border border-slate-200 bg-white py-2 text-slate-800 shadow-xl scrollbar-thin scrollbar-track-transparent scrollbar-thumb-slate-300">
    @if ($hasSuggestions)
      @foreach (['products' => 'Productos', 'categories' => 'Categorías', 'brands' => 'Marcas'] as $type => $label)
        @if (!empty($suggestions[$type]))
          <div class="px-4 pt-2 pb-1">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">
              {{ $label }}
            </h3>
          </div>
          @foreach ($suggestions[$type] as $suggestion)
            <button type="button" wire:key="{{ $type }}-{{ $suggestion['id'] }}"
              wire:click="searchSuggestion(@js($suggestion['name']))"
              class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-sm transition-colors hover:bg-slate-100 focus:bg-slate-100 focus:outline-none cursor-pointer">
              <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500">
                @if ($type === 'products')
                  <x-icons.cart class="size-4" />
                @elseif ($type === 'categories')
                  <x-icons.category class="size-4" />
                @else
                  <x-icons.brand class="size-4" />
                @endif
              </span>
              <span class="font-medium">
                {{ $suggestion['name'] }}
              </span>
              <span class="ml-auto text-xs text-slate-400">
                {{ match ($type) {
                    'products' => 'Producto',
                    'categories' => 'Categoría',
                    'brands' => 'Marca',
                } }}
              </span>
            </button>
          @endforeach
        @endif
      @endforeach
    @else
      <p class="px-4 py-5 text-center text-sm text-slate-500">
        No se encontraron sugerencias.
      </p>
    @endif
    <div class="border-t border-slate-100 px-4 py-3">
      <button type="submit" form="product-search-form"
        class="text-sm font-semibold text-cyan-700 hover:text-cyan-900 cursor-pointer">
        Buscar "{{ $query }}"
        <span aria-hidden="true">&rarr;</span>
      </button>
    </div>
  </div>
</div>
