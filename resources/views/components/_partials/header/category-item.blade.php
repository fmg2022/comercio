@props(['category'])

@php
  $hasChildren = $category->children->isNotEmpty();
@endphp

<li x-data="{ expanded: false }" class="border-b border-white/10 last:border-0">
  @if ($hasChildren)
    <div class="flex items-center gap-2">
      <a href="{{ route('product.index', ['categories' => [$category->name]]) }}" @click="$dispatch('categories-close')"
        class="grow min-w-0 px-5 py-3 text-lg rounded-lg hover:bg-sky-800/50" wire:navigate>
        {{ $category->name }}
      </a>
      <button type="button" @click="expanded = !expanded" :aria-expanded="expanded"
        aria-label="Mostrar subcategorías de {{ $category->name }}" class="shrink-0 p-3 rounded-lg hover:bg-sky-800/50">
        <x-icons.arrowBottom ::class="{ 'rotate-180': expanded }" class="transition-transform duration-200" />
      </button>
    </div>
    <div x-cloak x-show="expanded" x-transition:enter="transition ease-out duration-200"
      x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
      x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0"
      x-transition:leave-end="opacity-0 -translate-y-2">
      <ul class="ml-5 pl-2 border-l border-sky-800/80">
        @foreach ($category->children as $child)
          <x-_partials.header.category-item :category="$child" />
        @endforeach
      </ul>
    </div>
  @else
    <a href="{{ route('product.index', ['categories' => [$category->name]]) }}" @click="$dispatch('categories-close')"
      class="block px-5 py-3 text-lg rounded-lg hover:bg-sky-800/50 hover:text-sky-300" wire:navigate>
      {{ $category->name }}
    </a>
  @endif
</li>
