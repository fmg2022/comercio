@props(['categoriesNav'])

<nav class="px-2 my-4 flex" aria-label="Breadcrumb">
  <ol
    class="inline-flex items-center flex-wrap space-x-1 md:space-x-2 rtl:space-x-reverse text-sm font-medium text-gray-500  [&_a]:hover:text-purple-500">
    <li class="inline-flex items-center">
      <a href="{{ route('home') }}" class="inline-flex items-center gap-2" wire:navigate>
        <svg width=" 12" height="12" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="currentColor"
          viewBox="0 0 20 20">
          <path
            d="m19.707 9.293-2-2-7-7a1 1 0 0 0-1.414 0l-7 7-2 2a1 1 0 0 0 1.414 1.414L2 10.414V18a2 2 0 0 0 2 2h3a1 1 0 0 0 1-1v-4a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v4a1 1 0 0 0 1 1h3a2 2 0 0 0 2-2v-7.586l.293.293a1 1 0 0 0 1.414-1.414Z" />
        </svg>
        Inicio
      </a>
    </li>
    @forelse ($categoriesNav as $name)
      <li @if ($loop->last) aria-current="page" @endif>
        <div class="flex items-center gap-1">
          <svg width="10" height="10" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
            viewBox="0 0 6 10">
            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="m1 9 4-4-4-4" />
          </svg>
          @if (!$loop->last)
            <a href="{{ route('product.index', ['query' => $name]) }}" class="ms-1 md:ms-2" wire:navigate>
              {{ $name }}</a>
          @else
            <span class="ms-1 md:ms-2">
              {{ $name }}
            </span>
          @endif
        </div>
      </li>
    @empty
    @endforelse
  </ol>
</nav>
