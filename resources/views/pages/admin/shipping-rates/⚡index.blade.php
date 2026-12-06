<?php

use App\Models\ShippingRate;
use Livewire\Attributes\{Computed, Layout, On};
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts::dashboard')] class extends Component {
    use WithPagination;

    public string $modalMode = 'show';
    public bool $modalOpen = false;

    public ?int $rateId = null;
    public string $rateName = '';
    public ?string $description = null,
        $validFrom = null,
        $validUntil = null;
    public float $minDistance = 0,
        $maxDistance = 0,
        $cost = 0;
    public bool $isActive = false;

    protected function rules(): array
    {
        return [
            'rateName' => 'required|string|max:100',
            'description' => 'nullable|string|max:1000',
            'validFrom' => 'required|date',
            'validUntil' => 'nullable|date|after_or_equal:validFrom',
            'minDistance' => 'required|numeric|min:0',
            'maxDistance' => 'required|numeric|gt:minDistance',
            'cost' => 'required|numeric|min:0',
            'isActive' => 'required|boolean',
        ];
    }

    protected function messages(): array
    {
        return [
            'rateName.required' => 'Debes ingresar el nombre de la tarifa.',
            'rateName.max' => 'El nombre de la tarifa no puede superar los 100 caracteres.',
            'description.max' => 'La descripción no puede superar los 1000 caracteres.',
            'validFrom.required' => 'Debes ingresar la fecha de inicio de vigencia.',
            'validFrom.date' => 'La fecha de inicio de vigencia no es válida.',
            'validUntil.date' => 'La fecha de finalización de vigencia no es válida.',
            'validUntil.after_or_equal' => 'La fecha de finalización debe ser igual o posterior a la fecha de inicio.',
            'minDistance.required' => 'Debes ingresar la distancia mínima.',
            'minDistance.numeric' => 'La distancia mínima debe ser un número.',
            'minDistance.min' => 'La distancia mínima no puede ser negativa.',
            'maxDistance.required' => 'Debes ingresar la distancia máxima.',
            'maxDistance.numeric' => 'La distancia máxima debe ser un número.',
            'maxDistance.gt' => 'La distancia máxima debe ser mayor que la distancia mínima.',
            'cost.required' => 'Debes ingresar el costo del envío.',
            'cost.numeric' => 'El costo debe ser un número.',
            'cost.min' => 'El costo no puede ser negativo.',
            'isActive.required' => 'Debes indicar si la tarifa está activa.',
            'isActive.boolean' => 'El estado de la tarifa no es válido.',
        ];
    }

    #[Computed]
    public function shippingRates()
    {
        return ShippingRate::query()->orderByDesc('id')->paginate(10);
    }
    #[Computed]
    public function shippingRatesCount(): array
    {
        $counts = ShippingRate::query()
            ->selectRaw(
                '
                COUNT(*) as total,
                COALESCE(SUM(is_active = 1), 0) as active,
                COALESCE(SUM(is_active = 0), 0) as inactive
                ',
            )
            ->first();
        return [
            'total' => (int) $counts->total,
            'active' => (int) $counts->active,
            'inactive' => (int) $counts->inactive,
        ];
    }

    // Modal
    private function fillRatesModal(ShippingRate $shippingRate, string $mode): void
    {
        $this->resetValidation();
        $this->rateId = $shippingRate->id;
        $this->rateName = $shippingRate->name;
        $this->description = $shippingRate->description;
        $this->validFrom = $shippingRate->valid_from?->format('Y-m-d\TH:i');
        $this->validUntil = $shippingRate->valid_until?->format('Y-m-d\TH:i');
        $this->minDistance = (float) $shippingRate->min_distance;
        $this->maxDistance = (float) $shippingRate->max_distance;
        $this->cost = (float) $shippingRate->cost;
        $this->isActive = (bool) $shippingRate->is_active;

        $this->modalMode = $mode;
        $this->modalOpen = true;
    }

    private function hasOverlappingRate(array $data): bool
    {
        if (!$data['is_active']) {
            return false;
        }

        return ShippingRate::query()
            ->where('is_active', true)
            ->when($this->rateId, fn($query) => $query->where('id', '!=', $this->rateId))
            ->where('min_distance', '<=', $data['max_distance'])
            ->where('max_distance', '>', $data['min_distance'])
            ->where('valid_from', '<', $data['valid_until'] ?? '9999-12-31 23:59:59')
            ->where(function ($query) use ($data) {
                $query->whereNull('valid_until')->orWhere('valid_until', '>', $data['valid_from']);
            })
            ->exists();
    }

    public function showRatesModal(int $id)
    {
        abort_unless(auth()->user()?->can('view_shipping_rates'), 403);

        $shippingRate = ShippingRate::findOrFail($id);

        $this->fillRatesModal($shippingRate, 'show');
    }

    public function editRatesModal(int $id)
    {
        abort_unless(auth()->user()?->can('manage_shipping_rates'), 403);

        $shippingRate = ShippingRate::findOrFail($id);

        $this->fillRatesModal($shippingRate, 'edit');
    }

    public function createRatesModal()
    {
        abort_unless(auth()->user()?->can('manage_shipping_rates'), 403);

        $this->resetValidation();
        $this->reset('rateId', 'rateName', 'description', 'validFrom', 'validUntil', 'minDistance', 'maxDistance', 'cost', 'isActive');

        $this->modalOpen = true;
        $this->modalMode = 'create';
    }

    #[On('closeModal')]
    public function closeModal()
    {
        $this->resetValidation();
        $this->reset('rateId', 'rateName', 'description', 'validFrom', 'validUntil', 'minDistance', 'maxDistance', 'cost', 'isActive');

        $this->modalOpen = false;
        $this->modalMode = 'show';
    }

    public function saveShippingRates()
    {
        abort_unless(auth()->user()?->can('manage_shipping_rates'), 403);
        if (!in_array($this->modalMode, ['create', 'edit'], true)) {
            return;
        }

        $this->rateName = trim($this->rateName);
        $validated = $this->validate();

        if ($this->modalMode === 'edit') {
            $this->validate([
                'rateId' => 'required|integer|exists:shipping_rates,id',
            ]);
        }

        $data = [
            'name' => trim($validated['rateName']),
            'description' => filled($validated['description']) ? trim($validated['description']) : null,
            'valid_from' => $validated['validFrom'],
            'valid_until' => $validated['validUntil'],
            'min_distance' => $validated['minDistance'],
            'max_distance' => $validated['maxDistance'],
            'cost' => $validated['cost'],
            'is_active' => $validated['isActive'],
        ];

        if ($this->hasOverlappingRate($data)) {
            $this->addError('minDistance', 'Existe otra tarifa activa con un rango de distancia y vigencia superpuestos.');
            return;
        }

        if ($this->modalMode === 'create') {
            ShippingRate::create($data);
            $message = 'Tarifa creada correctamente.';
            $this->resetPage();
        } else {
            $shippingRate = ShippingRate::findOrFail($this->rateId);
            $shippingRate->update($data);
            $message = 'Tarifa actualizada correctamente.';
        }

        $this->dispatch('notification', message: $message, type: 'success');
        $this->closeModal();
        unset($this->shippingRates, $this->shippingRatesCount);
    }

    public function confirmDelete(int $id): void
    {
        abort_unless(auth()->user()?->can('manage_shipping_rates'), 403);
        $rate = ShippingRate::findOrFail($id);
        $this->resetErrorBag('delete');
        $this->dispatch('open-delete', id: $rate->id, name: $rate->name);
    }

    public function deleteShippingRate(int $rateId): void
    {
        abort_unless(auth()->user()?->can('manage_shipping_rates'), 403);

        $validated = validator(['rateId' => $rateId], ['rateId' => ['required', 'integer', 'exists:shipping_rates,id']])->validate();
        $rate = ShippingRate::findOrFail($validated['rateId']);

        if ($rate->shippings()->exists()) {
            $this->addError('delete', 'No se puede eliminar la tarifa porque tiene envíos asociados. Puedes desactivarla en su lugar.');
            return;
        }

        $rate->delete();
        $this->resetErrorBag('delete');
        $this->dispatch('close-delete');
        $this->dispatch('notification', type: 'success', message: 'Tarifa eliminada correctamente.');
        unset($this->shippingRates, $this->shippingRatesCount);
    }
};
?>

<div x-data="{
    modalOpen: $wire.entangle('modalOpen'),
    modalMode: $wire.entangle('modalMode'),
}">
  <x-sections.headerTitle class="flex justify-between items-center">
    <x-slot:textTitle>Tarifas de Envío</x-slot:textTitle>

    @can('manage_shipping_rates')
      <button type="button" wire:click="createRatesModal()" data-close-menu
        class="relative px-3 py-2.5 font-semibold text-white bg-blue-800 rounded-lg hover:bg-blue-700 cursor-pointer">
        Nueva tarifa
        <span wire:loading wire:target="createRatesModal" wire:loading.flex
          class="absolute inset-0 bg-slate-700 opacity-60 z-10 items-center justify-center">
          <x-icons.animate.spinner class="size-4" />
        </span>
      </button>
    @endcan
  </x-sections.headerTitle>
  <section class="w-full max-w-3xl px-2 py-3.5 mx-auto mb-5 flex items-center justify-around bg-slate-800/80 rounded-xl">
    @php($ratesCounts = $this->shippingRatesCount)
    <p class="flex flex-col items-center gap-3">
      <span class="text-2xl font-semibold">{{ $ratesCounts['total'] }}</span>
      <span class="text-sm">Total</span>
    </p>
    <p class="flex flex-col items-center gap-3">
      <span class="text-2xl font-semibold text-green-500">{{ $ratesCounts['active'] }}</span>
      <span class="text-sm">Activas</span>
    </p>
    <p class="flex flex-col items-center gap-3">
      <span class="text-2xl font-semibold text-gray-400">{{ $ratesCounts['inactive'] }}</span>
      <span class="text-sm">Inactivas</span>
    </p>
  </section>
  <div class="relative">
    <x-_partials.loading-overlay class="bg-slate-900/60 text-slate-200"
      target="showRatesModal, editRatesModal, saveShippingRates,deleteShippingRate" />
    <x-tables.table>
      <x-slot:thead>
        <tr class="text-left">
          <th>#</th>
          <th>Nombre</th>
          <th>Distancia</th>
          <th>Costo</th>
          <th>Estado</th>
          <th class="text-right">Opciones</th>
        </tr>
      </x-slot:thead>
      <x-slot:tbody>
        @forelse ($this->shippingRates as $index => $rates)
          <tr>
            <td>{{ ($this->shippingRates->currentPage() - 1) * $this->shippingRates->perPage() + $index + 1 }}</td>
            <td class="font-bold">{{ $rates->name }}</td>
            <td>{{ (float) $rates->min_distance . ' ~ ' . (float) $rates->max_distance . ' km' }}</td>
            <td>${{ number_format($rates->cost, 2, ',', '.') }}</td>
            <td>
              @php($status = $rates->status)
              <span @class([
                  "font-semibold before:content-['●'] before:me-px",
                  'text-green-500' => $status === 'active',
                  'text-blue-500' => $status === 'upcoming',
                  'text-orange-500' => $status === 'expired',
                  'text-gray-500' => $status === 'inactive',
              ])>
                {{ match ($status) {
                    'active' => 'Activa',
                    'upcoming' => 'Próximamente',
                    'expired' => 'Vencida',
                    'inactive' => 'Inactiva',
                } }}
              </span>
            </td>
            <td>
              <div x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false"
                class="relative flex justify-end">
                <button type="button" @click="open = !open" :aria-expanded="open" aria-haspopup="true"
                  class="inline-flex items-center justify-center p-1.5 rounded-full cursor-pointer hover:bg-slate-900">
                  <x-icons.threeDotsX class="size-6" />
                </button>

                <div x-cloak x-show="open" x-transition:enter="transition ease-out duration-150"
                  x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                  x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100 scale-100"
                  x-transition:leave-end="opacity-0 scale-95" class="absolute z-50 right-12 -top-1/4"
                  @click="if ($event.target.closest('[data-close-menu]')) open = false">
                  <ul
                    class="w-max py-2 bg-slate-800 border border-slate-700 rounded-md text-xs text-slate-300 font-semibold">
                    @can('view_shipping_rates')
                      <li>
                        <button type="button" wire:click="showRatesModal({{ $rates->id }})" data-close-menu
                          class="relative w-full px-4 py-2.5 flex items-center gap-3 cursor-pointer hover:bg-slate-700 transition-colors">
                          <x-icons.show class="size-5" />
                          Detalles
                          <span wire:loading wire:target="showRatesModal({{ $rates->id }})" wire:loading.flex
                            class="absolute inset-0 bg-slate-700 opacity-60 z-10 items-center justify-center">
                            <x-icons.animate.spinner class="size-4" />
                          </span>
                        </button>
                      </li>
                    @endcan
                    @can('manage_shipping_rates')
                      <li>
                        <button type="button" wire:click="editRatesModal({{ $rates->id }})" data-close-menu
                          class="relative w-full px-4 py-2.5 flex items-center gap-3 cursor-pointer hover:bg-slate-700 transition-colors">
                          <x-icons.edit class="size-5" />
                          Editar
                          <span wire:loading wire:target="editRatesModal({{ $rates->id }})" wire:loading.flex
                            class="absolute inset-0 bg-slate-700 opacity-60 z-10 items-center justify-center">
                            <x-icons.animate.spinner class="size-4" />
                          </span>
                        </button>
                      </li>
                      <li>
                        <button type="button" wire:click="confirmDelete({{ $rates->id }})" data-close-menu
                          class="relative w-full px-4 py-2.5 flex items-center gap-3 cursor-pointer hover:bg-slate-700 transition-colors">
                          <x-icons.trash class="size-5" />
                          Eliminar
                          <span wire:loading wire:target="confirmDelete({{ $rates->id }})" wire:loading.flex
                            class="absolute inset-0 bg-slate-700 opacity-60 z-10 items-center justify-center">
                            <x-icons.animate.spinner class="size-4" />
                          </span>
                        </button>
                      </li>
                    @endcan
                  </ul>
                </div>
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="6" class="text-center font-semibold text-slate-300">No hay tarifas registradas</td>
          </tr>
        @endforelse
      </x-slot:tbody>
    </x-tables.table>
    <div class="mt-1">
      {{ $this->shippingRates->onEachSide(1)->links('pages.dashboard.partials.wirePagination') }}
    </div>
  </div>

  {{-- MODAL SHOW/EDIT/CREATE --}}
  <div x-cloak x-show="modalOpen" x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0" class="fixed inset-0 z-40 flex items-center justify-center bg-black/60 p-3"
    @click.self="$wire.closeModal()" @keydown.escape.window="$wire.closeModal()">
    <div
      class="w-full max-w-2xl max-h-[90vh] p-5 flex flex-col gap-4 bg-white rounded-lg shadow-xl overflow-y-auto scrollbar-track-transparent scrollbar-thumb-slate-300/50"
      @click.stop>
      <div class="flex items-start justify-between gap-3 pb-3 border-b border-gray-200">
        <div class="min-w-0">
          <h2 class="text-xl sm:text-2xl text-purple-900 font-semibold">
            {{ $modalMode === 'show' ? 'Detalle de la tarifa' : ($modalMode === 'edit' ? 'Actualizar tarifa' : 'Nueva tarifa') }}
          </h2>
          @if ($modalMode !== 'create')
            <p class="mt-1 text-sm text-gray-500 truncate">
              {{ $rateName ?? 'S/N' }}
            </p>
          @endif
        </div>
      </div>
      <form wire:submit="saveShippingRates" class="w-full flex flex-col gap-5 text-gray-700">
        <div wire:key="shipping-rate-modal-{{ $modalMode }}-{{ $rateId ?? 'new' }}">
          <fieldset class="w-full flex flex-col gap-6">
            <section>
              <h3 class="mb-3 text-lg font-semibold text-purple-900">Información general</h3>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label class="block mb-2 font-semibold" for="name">Nombre</label>
                  <input type="text" id="name" autocomplete="off"
                    class="w-full px-3 py-2 text-gray-900 text-base bg-white border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-purple-500 disabled:bg-gray-100 disabled:cursor-not-allowed"
                    wire:model="rateName" @disabled($modalMode === 'show') required>
                  @error('rateName')
                    <span class="text-red-500 text-xs">{{ $message }}</span>
                  @enderror
                </div>
                <div>
                  <label class="block mb-2 font-semibold" for="cost">Costo ($)</label>
                  <input type="number" step="0.01" min="0" id="cost" autocomplete="off"
                    class="w-full px-3 py-2 text-gray-900 text-base bg-white border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-purple-500 disabled:bg-gray-100 disabled:cursor-not-allowed"
                    wire:model="cost" @disabled($modalMode === 'show') required>
                  @error('cost')
                    <span class="text-red-500 text-xs">{{ $message }}</span>
                  @enderror
                </div>
              </div>
            </section>
            <section class="pt-4 border-t border-gray-200">
              <h3 class="mb-3 text-lg font-semibold text-purple-900">
                Distancia
                <span class="text-sm font-normal text-gray-500">(km)</span>
              </h3>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label class="block mb-2 font-semibold" for="minDistance">
                    Mínima
                  </label>
                  <input type="number" step="0.01" min="0" id="minDistance" autocomplete="off"
                    class="w-full px-3 py-2 text-gray-900 text-base bg-white border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-purple-500 disabled:bg-gray-100 disabled:cursor-not-allowed"
                    wire:model="minDistance" @disabled($modalMode === 'show') required>
                  @error('minDistance')
                    <span class="text-red-500 text-xs">{{ $message }}</span>
                  @enderror
                </div>
                <div>
                  <label class="block mb-2 font-semibold" for="maxDistance">
                    Máxima
                  </label>
                  <input type="number" step="0.01" min="0" id="maxDistance" autocomplete="off"
                    class="w-full px-3 py-2 text-gray-900 text-base bg-white border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-purple-500 disabled:bg-gray-100 disabled:cursor-not-allowed"
                    wire:model="maxDistance" @disabled($modalMode === 'show') required>
                  @error('maxDistance')
                    <span class="text-red-500 text-xs">{{ $message }}</span>
                  @enderror
                </div>
              </div>
            </section>
            <section class="pt-4 border-t border-gray-200">
              <h3 class="mb-3 text-lg font-semibold text-purple-900">Vigencia</h3>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label class="block mb-2 font-semibold" for="validFrom">
                    Desde
                  </label>
                  <input type="datetime-local" id="validFrom" autocomplete="off"
                    class="w-full min-w-0 px-3 py-2 text-gray-900 text-base bg-white border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-purple-500 disabled:bg-gray-100 disabled:cursor-not-allowed"
                    wire:model="validFrom" @disabled($modalMode === 'show') required>
                  @error('validFrom')
                    <span class="text-red-500 text-xs">{{ $message }}</span>
                  @enderror
                </div>
                <div>
                  <label class="block mb-2 font-semibold" for="validUntil">
                    Hasta
                  </label>
                  <input type="datetime-local" id="validUntil" autocomplete="off"
                    class="w-full min-w-0 px-3 py-2 text-gray-900 text-base bg-white border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-purple-500 disabled:bg-gray-100 disabled:cursor-not-allowed"
                    wire:model="validUntil" @disabled($modalMode === 'show')>
                  @error('validUntil')
                    <span class="text-red-500 text-xs">{{ $message }}</span>
                  @enderror
                </div>
              </div>
            </section>
            <section class="pt-4 border-t border-gray-200">
              <div class="group flex flex-wrap items-center justify-center gap-x-5 gap-y-3">
                <p class="font-semibold">Estado de la tarifa:</p>
                <x-inputs.checkSwitch class="bg-slate-200 checked:bg-green-700 cursor-pointer"
                  classLabel="bg-white border-slate-300 peer-checked/switch:border-green-700 cursor-pointer"
                  wire:model="isActive" x-bind:disabled="modalMode === 'show'"
                  x-bind:class="{ 'cursor-not-allowed opacity-70': modalMode === 'show' }" />
                <p class="font-semibold">
                  <span class="hidden text-green-700 group-has-checked:inline">
                    Activo
                  </span>
                  <span class="inline text-gray-700 group-has-checked:hidden">
                    Inactivo
                  </span>
                </p>
              </div>
            </section>
            <section class="pt-4 border-t border-gray-200">
              <label for="description" class="block mb-2 font-semibold">
                Descripción
              </label>
              <textarea id="description" rows="3" wire:model="description" @readonly($modalMode === 'show')
                placeholder="Breve descripción de la tarifa..."
                class="w-full px-3 py-2 text-gray-900 bg-white border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-purple-500 read-only:bg-gray-100 read-only:cursor-not-allowed"></textarea>
              @error('description')
                <span class="text-red-500 text-xs">{{ $message }}</span>
              @enderror
            </section>
          </fieldset>
          <div class="w-full flex items-center justify-center gap-4 pt-4 mt-5 border-t border-gray-200">
            @if ($modalMode !== 'show')
              <button type="submit" wire:target="saveShippingRates" wire:loading.attr="disabled"
                class="px-4 py-2 bg-green-800 text-white font-semibold rounded-md hover:bg-green-700 disabled:opacity-60">
                <span wire:loading.remove wire:target="saveShippingRates">
                  {{ $modalMode === 'create' ? 'Crear' : 'Actualizar' }}
                </span>
                <span wire:loading wire:target="saveShippingRates">
                  <x-icons.animate.spinner class="size-5 inline" />
                  {{ $modalMode === 'create' ? 'Creando...' : 'Actualizando...' }}
                </span>
              </button>
            @endif
            <button type="button" wire:click="closeModal" wire:target="closeModal" wire:loading.attr="disabled"
              class="px-4 py-2 bg-red-700 text-white font-semibold rounded-md hover:bg-red-600 disabled:opacity-60">
              <span wire:loading.remove wire:target="closeModal">
                Cerrar
              </span>
              <span wire:loading wire:target="closeModal">
                <x-icons.animate.spinner class="size-5 inline" />
                Cerrando...
              </span>
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>

  {{-- MODAL DELETE --}}
  <dialog wire:ignore.self
    class="top-1/2 left-1/2 -translate-1/2 backdrop:bg-black/60 backdrop:backdrop-blur-sm rounded-lg overflow-hidden w-[calc(100%-1.5rem)] max-w-md"
    x-ref="dialogD"
    x-effect="
    if (openD && !$refs.dialogD.open) {
        $refs.dialogD.showModal();
    } else if (!openD && $refs.dialogD.open) {
        $refs.dialogD.close();
    }"
    @cancel.prevent="openD = false" @click.self="openD = false"
    @open-delete.window="openD = true;
    rateId = $event.detail.id;
    rateName = $event.detail.name;"
    @close-delete.window="openD = false; 
    rateId = null; 
    rateName = '';" x-data="{ openD: false, rateId: null, rateName: '' }"
    closedby="any">
    <div class="relative flex flex-col gap-4 p-6 bg-white">
      <div class="flex flex-col items-center text-center gap-3">
        <div class="flex items-center justify-center size-14 rounded-full bg-red-100">
          <x-icons.warning class="size-8 text-red-600" />
        </div>
        <h2 class="text-xl font-semibold text-gray-900">
          Eliminar tarifa
        </h2>
        <p class="text-sm text-gray-600">
          ¿Estás seguro de que deseas eliminar esta tarifa de envío?
        </p>
      </div>
      <div class="p-4 bg-gray-50 border border-gray-200 rounded-md">
        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide">
          Tarifa seleccionada
        </p>
        <p class="mt-1 text-base font-semibold text-gray-900 wrap-break-word" x-text="rateName">
        </p>
      </div>
      <p class="text-sm text-red-600 text-center">
        Esta acción no se puede deshacer.
      </p>
      @error('delete')
        <p class="mb-4 text-sm text-red-600 text-center">
          {{ $message }}
        </p>
      @enderror
      <div class="flex items-center justify-center gap-3">
        <button type="button" @click="openD = false"
          class="px-4 py-2 bg-gray-200 text-gray-800 font-semibold rounded-md hover:bg-gray-300 cursor-pointer">
          Cancelar
        </button>
        <button type="button" @click="$wire.deleteShippingRate(rateId)" wire:target="deleteShippingRate"
          wire:loading.attr="disabled"
          class="px-4 py-2 bg-red-700 text-white font-semibold rounded-md
        hover:bg-red-600 disabled:opacity-60 disabled:cursor-not-allowed">
          <span wire:loading.remove wire:target="deleteShippingRate">
            Eliminar
          </span>
          <span wire:loading wire:target="deleteShippingRate">
            <x-icons.animate.spinner class="size-5 inline" />
            Eliminando...
          </span>
        </button>
      </div>
    </div>
  </dialog>
</div>
