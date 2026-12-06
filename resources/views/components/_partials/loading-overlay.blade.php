@props(['target', 'text' => 'Cargando...'])

{{-- Es necesario tener un parent por lo menos con la clase "relative" para que funcione --}}
<div wire:loading.flex wire:target="{{ $target }}"
  {{ $attributes->merge(['class' => 'absolute inset-0 z-10 items-center justify-center gap-2 font-bold rounded-b-xl']) }}>
  <x-icons.animate.spinner class="size-7 text-sky-600" />
  {{ $text }}
</div>
