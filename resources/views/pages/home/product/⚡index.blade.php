<?php

use App\Models\{Brand, Category, Offer, Product};
use App\Services\ProductSearchService;
use Illuminate\Support\Collection;
use Livewire\Attributes\{Computed, Url, Validate};
use Livewire\Component;

new class extends Component {
    public array $categoriesNav, $sorts, $containersProduct;
    public Collection $brandsProducts, $categoriesProduct, $products;

    #[Url(as: 'query')]
    #[Validate('nullable|string|max:255')]
    public string $query = '';

    #[Url(as: 'offer_id')]
    #[Validate('nullable|integer')]
    public ?int $offerId = null;

    #[Url(as: 'categories', history: true)]
    public array $selectedCategories = [];

    #[Url(as: 'brands', history: true)]
    public array $selectedBrands = [];

    #[Url(as: 'container', history: true)]
    public array $selectedContainer = [];

    #[Url(as: 'sort', history: true)]
    public string $selectedSort = 'Más vendidos';

    #[Url(as: 'display', history: true)]
    public string $selectedDisplay = 'grilla';

    public Collection $originalProducts, $filteredProducts;

    public function mount(ProductSearchService $service)
    {
        $this->sorts = ['Más vendidos', 'Menor precio', 'Mayor precio', 'A-Z', 'Z-A'];

        $this->validateDisplay();

        // Es obtenido desde la URL
        if ($this->query !== '') {
            $this->resolveQuery($service);
        } elseif ($this->offerId !== null) {
            $this->getByOffer($service);
        } elseif (!empty($this->selectedCategories)) {
            $this->getByCategories($service);
        } elseif (!empty($this->selectedBrands)) {
            $this->getByBrands($service);
        } else {
            $this->redirectRoute('home');
            return;
        }

        $this->originalProducts = $this->products;
        $this->originalProducts->loadCount([
            'orders' => fn($query) => $query->paid(),
        ]);
        $this->selectedSort = in_array($this->selectedSort, $this->sorts, true) ? $this->selectedSort : 'Más vendidos';

        $this->applyFilters();
    }

    #[Computed]
    public function offers()
    {
        return Offer::with(['offerTemplate:id,name,offer_type_id,buy_qty,pay_qty', 'offerTemplate.offerType:id,slug,name'])
            ->active()
            ->get()
            ->keyBy('id');
    }

    public function updated(string $property): void
    {
        $property = explode('.', $property, 2)[0];

        match ($property) {
            'selectedCategories', 'selectedBrands', 'selectedContainer' => $this->applyFilters(),
            'selectedSort' => $this->applySorting(),
            'selectedDisplay' => $this->validateDisplay(),
            default => null,
        };
    }

    public function clearFilters(): void
    {
        $this->selectedCategories = [];
        $this->selectedBrands = [];
        $this->selectedContainer = [];

        $this->applyFilters();
    }

    //  --- Métodos privados auxiliares ---
    protected function applyFilters(): void
    {
        $selectedIds = collect($this->selectedCategories)->unique()->values();
        $categories = Category::query()
            ->get(['id', 'parent_id', 'nivel'])
            ->keyBy('id');
        $selected = $selectedIds->map(fn($id) => $categories->get($id))->filter();
        $parentIdsToExclude = collect();

        foreach ($selected as $category) {
            $parentId = $category->parent_id;
            while ($parentId !== null) {
                if ($selectedIds->contains((int) $parentId)) {
                    $parentIdsToExclude->push((int) $parentId);
                }
                $parentId = $categories->get($parentId)?->parent_id;
            }
        }

        $mostSpecificCategories = $selected->reject(fn(Category $category) => $parentIdsToExclude->contains((int) $category->id));
        $categoryIds = $mostSpecificCategories->flatMap(fn(Category $category) => $category->children()->exists() ? $category->leafDescendantIds() : [$category->id])->map(fn($id) => (int) $id)->unique()->values()->all();

        $this->filteredProducts = $this->originalProducts->filter(fn($product) => (empty($this->selectedCategories) || in_array((int) $product->category_id, $categoryIds, true)) && (empty($this->selectedBrands) || in_array($product->brand_id, $this->selectedBrands)) && (empty($this->selectedContainer) || in_array($product->container, $this->selectedContainer)))->values();

        $this->updateNavigation();
        $this->applySorting();
    }

    protected function updateNavigation(): void
    {
        $nav = [$this->categoriesNav[0] ?? null];

        if (!empty($this->selectedCategories)) {
            $nav = [];
            $categories = Category::whereIn('id', $this->selectedCategories)->get();
            foreach ($categories as $category) {
                $nav = array_merge($nav, array_values($category->breadcrumbs()));
            }
        }
        if (!empty($this->selectedBrands)) {
            $nav = array_merge($nav, $this->brandsProducts->whereIn('id', $this->selectedBrands)->pluck('name')->all());
        }
        if (!empty($this->selectedContainer)) {
            $nav = array_merge($nav, array_intersect($this->containersProduct, $this->selectedContainer));
        }
        $this->categoriesNav = array_values(array_unique($nav));
    }

    protected function applySorting(): void
    {
        if (!in_array($this->selectedSort, $this->sorts, true)) {
            $this->selectedSort = 'Más vendidos';
        }

        $this->products = match ($this->selectedSort) {
            'Más vendidos' => $this->filteredProducts->sortBy([['orders_count', 'desc'], ['name', 'asc']]),
            'Menor precio' => $this->filteredProducts->sortBy([['price', 'asc'], ['name', 'asc']]),
            'Mayor precio' => $this->filteredProducts->sortBy([['price', 'desc'], ['name', 'asc']]),
            'A-Z' => $this->filteredProducts->sortBy('name'),
            'Z-A' => $this->filteredProducts->sortByDesc('name'),
        };

        $this->products = $this->products->values();
    }

    protected function search(ProductSearchService $service): void
    {
        $this->products = $service->search($this->query);
        $this->categoriesNav = [$this->query];
        $this->brandsProducts = $service->getRelatedBrands($this->products);
        $this->categoriesProduct = $service->getRelatedCategories($this->products);
        $this->containersProduct = $this->products->pluck('container')->unique()->toArray();
    }

    protected function getByOffer(ProductSearchService $service): void
    {
        $offer = Offer::with('offerTemplate:id,name')->findOrFail($this->offerId);
        $this->products = $service->getProductsByOffer($offer->id);
        $this->categoriesNav = [$offer->offerTemplate->name];
        $this->brandsProducts = $service->getRelatedBrands($this->products);
        $this->categoriesProduct = $service->getRelatedCategories($this->products);
        $this->containersProduct = $this->products->pluck('container')->unique()->toArray();
    }

    protected function getByCategories(ProductSearchService $service): void
    {
        $this->products = $service->getProductsByCategories($this->selectedCategories);

        $relatedCategories = $service->getRelatedCategories($this->products);
        $categoryIds = $relatedCategories->flatMap(fn(Category $category) => array_keys($category->breadcrumbs()))->unique()->values();
        $categories = Category::query()->whereIn('id', $categoryIds)->get()->keyBy('id');

        $this->categoriesProduct = $categoryIds->map(fn($id) => $categories->get($id))->filter()->values();
        $this->brandsProducts = $service->getRelatedBrands($this->products);
        $this->containersProduct = $this->products->pluck('container')->unique()->toArray();
    }

    protected function getByBrands(ProductSearchService $service): void
    {
        $this->products = $service->getProductsByBrands($this->selectedBrands);
        $this->brandsProducts = $service->getRelatedBrands($this->products);
        $this->categoriesProduct = $service->getRelatedCategories($this->products);
        $this->containersProduct = $this->products->pluck('container')->unique()->values()->all();
    }

    protected function resolveQuery(ProductSearchService $service): void
    {
        $term = trim($this->query);
        $category = Category::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($term)])
            ->first(['id', 'name']);

        if ($category) {
            $this->selectedCategories = [$category->id];
            $this->categoriesNav = [$category->name];
            $this->getByCategories($service);
            return;
        }

        $brand = Brand::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($term)])
            ->first(['id', 'name']);

        if ($brand) {
            $this->selectedBrands = [$brand->id];
            $this->categoriesNav = [$brand->name];
            $this->getByBrands($service);
            return;
        }

        $this->search($service);
    }

    protected function validateDisplay(): void
    {
        if (!in_array($this->selectedDisplay, ['grilla', 'list'], true)) {
            $this->selectedDisplay = 'grilla';
        }
    }
};
?>

<div x-data="{ filtersOpen: false }">
  <x-breadcrumbs.categories :categoriesNav="$categoriesNav" />
  @if ($originalProducts->isNotEmpty())
    <div
      class="relative w-full px-3 py-2 mb-10 grid grid-cols-3 gap-3 items-center divide-x-2 divide-slate-300 border-b border-slate-300 bg-slate-200/65 rounded-xl">
      <div class="pe-3">
        <div class="hidden py-2 ms-5 text-base lg:flex lg:justify-start lg:items-baseline lg:gap-4">
          <h3 class="font-semibold">{{ end($categoriesNav) }}</h3>
          <span class="text-gray-500">{{ $products->count() }} productos</span>
        </div>
        <button type="button" @click="filtersOpen = true" aria-label="Abrir filtros"
          class="w-full py-3 flex items-center justify-center gap-3 cursor-pointer rounded-lg transition hover:bg-slate-800/10 lg:hidden">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
            stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M4 6h16M7 12h10m-7 6h4" />
          </svg>
          <span class="hidden sm:inline">Filtrar por</span>
        </button>
      </div>
      <div class="pe-3">
        <x-_partials.product.sort :sorts="$sorts" />
      </div>
      <div class="pe-3 grid grid-cols-2 gap-2 sm:grid-cols-3">
        <span class="hidden sm:grid sm:place-content-center md:px-2">Ver en</span>
        <label
          class="py-3 flex items-center justify-center cursor-pointer rounded-lg has-checked:bg-slate-800/10 has-checked:pointer-events-none hover:bg-slate-800/10">
          <input type="radio" name="display" class="hidden" value="list" wire:model.live="selectedDisplay">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">
            <path fill="currentColor"
              d="M19 18c.55 0 1 .45 1 1s-.45 1-1 1H5c-.55 0-1-.45-1-1s.45-1 1-1zm0-2H5c-1.654 0-3 1.346-3 3s1.346 3 3 3h14c1.654 0 3-1.346 3-3s-1.346-3-3-3m0-5c.55 0 1 .45 1 1s-.45 1-1 1H5c-.55 0-1-.45-1-1s.45-1 1-1zm0-2H5c-1.654 0-3 1.346-3 3s1.346 3 3 3h14c1.654 0 3-1.346 3-3s-1.346-3-3-3m0-5c.55 0 1 .45 1 1s-.45 1-1 1H5c-.55 0-1-.45-1-1s.45-1 1-1zm0-2H5C3.346 2 2 3.346 2 5s1.346 3 3 3h14c1.654 0 3-1.346 3-3s-1.346-3-3-3" />
          </svg>
        </label>
        <label
          class="py-3 flex items-center justify-center cursor-pointer rounded-lg has-checked:bg-slate-800/10 has-checked:pointer-events-none hover:bg-slate-800/10">
          <input type="radio" name="display" class="hidden" value="grilla" wire:model.live="selectedDisplay">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">
            <path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
              d="M2 18c0-1.54 0-2.31.347-2.876c.194-.317.46-.583.777-.777C3.689 14 4.46 14 6 14s2.31 0 2.876.347c.317.194.583.46.777.777C10 15.689 10 16.46 10 18s0 2.31-.347 2.877c-.194.316-.46.582-.777.776C8.311 22 7.54 22 6 22s-2.31 0-2.876-.347a2.35 2.35 0 0 1-.777-.776C2 20.31 2 19.54 2 18m12 0c0-1.54 0-2.31.347-2.876c.194-.317.46-.583.777-.777C15.689 14 16.46 14 18 14s2.31 0 2.877.347c.316.194.582.46.776.777C22 15.689 22 16.46 22 18s0 2.31-.347 2.877a2.36 2.36 0 0 1-.776.776C20.31 22 19.54 22 18 22s-2.31 0-2.876-.347a2.35 2.35 0 0 1-.777-.776C14 20.31 14 19.54 14 18M2 6c0-1.54 0-2.31.347-2.876c.194-.317.46-.583.777-.777C3.689 2 4.46 2 6 2s2.31 0 2.876.347c.317.194.583.46.777.777C10 3.689 10 4.46 10 6s0 2.31-.347 2.876c-.194.317-.46.583-.777.777C8.311 10 7.54 10 6 10s-2.31 0-2.876-.347a2.35 2.35 0 0 1-.777-.777C2 8.311 2 7.54 2 6m12 0c0-1.54 0-2.31.347-2.876c.194-.317.46-.583.777-.777C15.689 2 16.46 2 18 2s2.31 0 2.877.347c.316.194.582.46.776.777C22 3.689 22 4.46 22 6s0 2.31-.347 2.876c-.194.317-.46.583-.776.777C20.31 10 19.54 10 18 10s-2.31 0-2.876-.347a2.35 2.35 0 0 1-.777-.777C14 8.311 14 7.54 14 6"
              color="currentColor" />
          </svg>
        </label>
      </div>
    </div>
  @endif
  <section class="relative px-3 pb-6 mb-8 lg:flex lg:gap-10">
    @if ($originalProducts->isNotEmpty())
      <div x-cloak x-show="filtersOpen" x-transition.opacity.duration.200ms @click="filtersOpen = false"
        class="fixed inset-0 z-40 bg-slate-950/50 backdrop-blur-[2px] lg:hidden" aria-hidden="true"></div>
      <aside :class="{ 'translate-x-0!': filtersOpen }"
        class=" fixed inset-y-0 left-0 z-50 flex h-full w-[min(88%,340px)] flex-col -translate-x-full transition-transform duration-300 ease-in-out bg-sky-950 text-white shadow-2xl lg:sticky lg:top-24 lg:z-0 lg:h-[calc(100vh-7rem)] lg:w-72 lg:shrink-0 lg:translate-x-0 lg:rounded-xl lg:bg-sky-800 lg:shadow-lg"
        aria-label="Filtros de productos" @keydown.escape.window="filtersOpen = false">
        <div class="px-5 py-4 flex shrink-0 items-center justify-between border-b border-white/15">
          <div>
            <h3 class="text-lg font-bold">Filtrar productos</h3>
            <p class="mt-0.5 text-xs text-sky-200">
              Refiná tu búsqueda
            </p>
          </div>
          <button type="button" @click="filtersOpen = false"
            class="rounded-lg p-2 transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/50 lg:hidden"
            aria-label="Cerrar filtros">
            <x-icons.x />
          </button>
        </div>
        <div
          class="min-h-0 flex-1 overflow-y-auto overscroll-contain p-4 scrollbar-thin scrollbar-track-transparent scrollbar-thumb-white/30"
          wire:loading.class="pointer-events-none opacity-60"
          wire:target="selectedCategories, selectedBrands, selectedContainer">
          <div class="flex flex-col gap-5">
            <section>
              <h4
                class="mb-3 flex items-center justify-between border-b border-white/20 pb-2 text-sm font-bold uppercase tracking-wide">
                Categorías
                <span class="text-xs font-normal normal-case text-sky-200">
                  {{ count($selectedCategories) ?: '' }}
                </span>
              </h4>
              @php
                $baseLevel = $categoriesProduct->min('nivel') ?? 0;
              @endphp
              <div class="max-h-56 pe-2 flex flex-col gap-1 overflow-y-auto scrollbar-thin">
                @forelse ($categoriesProduct as $category)
                  @php
                    $depth = max(0, $category->nivel - $baseLevel);
                  @endphp
                  <div wire:key="category-{{ $category->id }}" style="padding-left: {{ $depth * 1.25 }}rem"
                    @class([
                        'rounded-lg transition-colors duration-150',
                        'bg-white/10' => $depth === 0,
                        'hover:bg-white/10' => $depth > 0,
                    ])>
                    <x-inputs.checkbox wire:model.live.debounce.250ms="selectedCategories" wire:loading.attr="disabled"
                      value="{{ $category->id }}" :labelClass="match ($depth) {
                          0 => 'font-bold text-sm text-white',
                          1 => 'font-semibold text-sm text-sky-100',
                          default => 'font-normal text-sm text-slate-200',
                      }" :labelFor="'checkbox_c' . $category->id">
                      {{ $category->name }}
                    </x-inputs.checkbox>
                  </div>
                @empty
                  <p class="py-3 text-center text-sm text-sky-200">
                    No hay categorías disponibles
                  </p>
                @endforelse
              </div>
            </section>
            <section>
              <h4
                class="mb-3 flex items-center justify-between border-b border-white/20 pb-2 text-sm font-bold uppercase tracking-wide">
                Marcas
                <span class="text-xs font-normal normal-case text-sky-200">
                  {{ count($selectedBrands) ?: '' }}
                </span>
              </h4>
              <div class="flex max-h-56 flex-col gap-1 overflow-y-auto pe-2 scrollbar-thin">
                @forelse ($brandsProducts as $brand)
                  <x-inputs.checkbox wire:model.live.debounce.250ms="selectedBrands" wire:loading.attr="disabled"
                    wire:key="brand-{{ $brand->id }}" value="{{ $brand->id }}" :labelClass="'font-medium text-sm'"
                    :labelFor="'checkbox_b' . $brand->id">
                    {{ $brand->name }}
                  </x-inputs.checkbox>
                @empty
                  <p class="py-3 text-center text-sm text-sky-200">
                    No hay marcas disponibles
                  </p>
                @endforelse
              </div>
            </section>
            <section>
              <h4
                class="mb-3 flex items-center justify-between border-b border-white/20 pb-2 text-sm font-bold uppercase tracking-wide">
                Tipo de envase
                <span class="text-xs font-normal normal-case text-sky-200">
                  {{ count($selectedContainer) ?: '' }}
                </span>
              </h4>
              <div class="flex max-h-56 flex-col gap-1 overflow-y-auto pe-2 scrollbar-thin">
                @forelse ($containersProduct as $container)
                  <x-inputs.checkbox wire:model.live.debounce.250ms="selectedContainer" wire:loading.attr="disabled"
                    wire:key="container-{{ $container }}" value="{{ $container }}" :labelClass="'font-medium text-sm'"
                    :labelFor="'checkbox_c' . $container">
                    {{ $container }}
                  </x-inputs.checkbox>
                @empty
                  <p class="py-3 text-center text-sm text-sky-200">
                    No hay envases disponibles
                  </p>
                @endforelse
              </div>
            </section>
          </div>
        </div>
        <div class="shrink-0 border-t border-white/15 p-4">
          <p class="mb-3 text-center text-xs text-sky-200">
            {{ $products->count() }} productos encontrados
          </p>
          @if (count($selectedCategories) || count($selectedBrands) || count($selectedContainer))
            <button type="button" wire:click="clearFilters" wire:loading.attr="disabled" wire:target="clearFilters"
              class="px-4 py-3 w-full flex items-center justify-center gap-3 rounded-lg bg-white text-sm font-semibold text-sky-900 transition hover:bg-sky-100 focus:outline-none focus:ring-2 focus:ring-white/50 disabled:opacity-50 cursor-pointer">
              <svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 16 16">
                <path d="M0 0h16v16H0z" fill="none" />
                <path fill="currentColor"
                  d="M13.76 13.804A1 1 0 0 1 12.78 15H12v-2.5a.5.5 0 0 0-1 0V15h-1v-2.5a.5.5 0 0 0-1 0V15H5v-2.5a.5.5 0 0 0-1 0V15h-.78a1 1 0 0 1-.98-1.196L3 10h10zM8 1a1 1 0 0 1 1 1v5h2a2 2 0 0 1 2 2H3a2 2 0 0 1 2-2h2V2a1 1 0 0 1 1-1" />
              </svg>
              <span wire:loading.remove wire:target="clearFilters">
                Limpiar filtros
              </span>
              <span wire:loading wire:target="clearFilters">
                Limpiando...
              </span>
            </button>
          @endif
        </div>
      </aside>
    @endif
    <section
      class="relative group h-fit grid [.grilla]:grid-cols-[repeat(auto-fill,minmax(264px,1fr))] [.list]:grid-cols-1 justify-items-center gap-5 lg:grow {{ $selectedDisplay }}">
      <x-_partials.loading-overlay class="bg-white/75 text-slate-700 rounded-xl"
        target="selectedCategories, selectedBrands, selectedContainer, selectedSort, selectedDisplay, clearFilters" />
      @forelse ($products as $product)
        <x-cards.product :product="$product" :offers="$this->offers" wire:key="product-{{ $product->id }}" />
      @empty
        <div class="col-span-full">
          <h2 class="mb-4 text-xl font-bold text-slate-700 sm:text-2xl">
            Parece que esta góndola no tiene lo que estás buscando.
          </h2>
          <p class="mb-8 text-base leading-relaxed text-slate-500">
            No encontramos productos que coincidan con tu búsqueda,
            pero no te preocupes. ¡Podés intentar lo siguiente!
          </p>
          <div class="mb-8 rounded-xl border border-slate-200 bg-slate-50 p-5 text-left">
            <h3 class="mb-4 font-bold text-slate-700">Te recomendamos:</h3>
            <ul class="space-y-3 text-sm text-slate-600">
              <li class="flex items-start gap-3">
                <span class="mt-0.5 text-emerald-600">✓</span>
                Probar con algún sinónimo.
              </li>
              <li class="flex items-start gap-3">
                <span class="mt-0.5 text-emerald-600">✓</span>
                Realizar una búsqueda más general.
              </li>
              <li class="flex items-start gap-3">
                <span class="mt-0.5 text-emerald-600">✓</span>
                Revisar la ortografía.
              </li>
              <li class="flex items-start gap-3">
                <span class="mt-0.5 text-emerald-600">✓</span>
                Utilizar una sola palabra.
              </li>
            </ul>
            <p class="mb-6 text-sm font-medium text-slate-500">
              ¡Seguro encontrás lo que necesitás!
            </p>
            <a href="{{ route('home') }}"
              class="px-6 py-3 inline-flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-600 font-semibold text-white shadow-sm transition-all duration-200 hover:bg-emerald-700 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 sm:w-auto">
              Volver al inicio
            </a>
          </div>
        </div>
      @endforelse
    </section>
  </section>
</div>
