<?php

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::dashboard')] class extends Component {
    public string $storeName = '';
    public ?string $phone = null;
    public string $address = '';
    public string $emailContact = '';
    public ?string $branches = null;

    public function mount(): void
    {
        $settings = Setting::pluck('value', 'key');
        $this->storeName = (string) ($settings['store_name'] ?? '');
        $this->phone = $settings['phone'] ?? null;
        $this->address = (string) ($settings['address'] ?? '');
        $this->emailContact = (string) ($settings['email_contact'] ?? '');
        $this->branches = $settings['branches'] ?? null;
    }

    protected function rules(): array
    {
        return [
            'storeName' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string'],
            'phone' => ['nullable', 'string'],
            'emailContact' => ['required', 'email'],
            'branches' => ['nullable', 'json'],
        ];
    }

    protected function messages(): array
    {
        return [
            'storeName.required' => 'Debes ingresar el nombre de la tienda.',
            'storeName.max' => 'El nombre de la tienda no puede superar los 255 caracteres.',
            'address.required' => 'Debes ingresar la dirección de la tienda.',
            'emailContact.required' => 'Debes ingresar el email de contacto.',
            'emailContact.email' => 'El email de contacto no es válido.',
            'branches.json' => 'El contenido de las sucursales debe ser un JSON válido.',
        ];
    }

    public function updateSettings(): void
    {
        $validated = $this->validate();
        $data = [
            'store_name' => trim($validated['storeName']),
            'address' => trim($validated['address']),
            'phone' => filled($validated['phone']) ? trim($validated['phone']) : null,
            'email_contact' => trim($validated['emailContact']),
            'branches' => filled($validated['branches']) ? $validated['branches'] : null,
        ];

        DB::transaction(function () use ($data) {
            foreach ($data as $key => $value) {
                Setting::updateOrCreate(['key' => $key], ['value' => $value]);
            }
        });

        Cache::forget('site_settings');
        $this->dispatch('notification', type: 'success', message: 'Configuración actualizada correctamente.');
    }
};
?>

<div>
  <x-sections.headerTitle>
    <x-slot:textTitle>Configuración de la tienda</x-slot:textTitle>
  </x-sections.headerTitle>

  <div class="h-max flex items-center justify-center pb-12 pt-4 px-4 sm:px-6">
    <div class="max-w-2xl w-full bg-slate-800 rounded-xl shadow-lg p-8">
      <h2 class="text-2xl font-bold text-white mb-6 text-center">Configuración General</h2>
      <form wire:submit="updateSettings" class="flex items-center justify-center gap-5 flex-wrap">
        <div class="w-full">
          <label for="storeName" class="block text-sm font-medium text-gray-300 mb-1">
            Nombre de la tienda
          </label>
          <input type="text" id="storeName" wire:model="storeName"
            class="w-full px-4 py-2 border border-gray-500 rounded-lg outline-0 focus:border-gray-300 transition">
          @error('storeName')
            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
          @enderror
        </div>
        <div class="w-full">
          <label for="phone" class="block text-sm font-medium text-gray-300 mb-1">
            Teléfono
          </label>
          <input type="text" id="phone" wire:model="phone"
            class="w-full px-4 py-2 border border-gray-500 rounded-lg outline-0 focus:border-gray-300 transition">
          @error('phone')
            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
          @enderror
        </div>
        <div class="w-full">
          <label for="address" class="block text-sm font-medium text-gray-300 mb-1">
            Dirección
          </label>
          <textarea id="address" rows="3" wire:model="address"
            class="w-full px-4 py-2 border border-gray-500 rounded-lg outline-0 focus:border-gray-300 transition"></textarea>
          @error('address')
            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
          @enderror
        </div>
        <div class="w-full">
          <label for="emailContact" class="block text-sm font-medium text-gray-300 mb-1">
            Email de contacto
          </label>
          <input type="email" id="emailContact" wire:model="emailContact"
            class="w-full px-4 py-2 border border-gray-500 rounded-lg outline-0 focus:border-gray-300 transition">
          @error('emailContact')
            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
          @enderror
        </div>
        {{-- <div class="w-full">
          <label for="branches" class="block text-sm font-medium text-gray-300 mb-1">
            Sucursales (JSON)
          </label>
          <textarea id="branches" rows="5" wire:model="branches"
            class="w-full px-4 py-2 border border-gray-500 rounded-lg font-mono text-sm outline-0 focus:border-gray-300 transition"></textarea>
          <p class="text-xs text-gray-400 mt-1">
            Formato JSON válido, ej:
            [{"nombre":"Local Centro","direccion":"Calle 123"}]
          </p>
          @error('branches')
            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
          @enderror
        </div> --}}
        <div class="w-full pt-4">
          <button type="submit" wire:target="updateSettings" wire:loading.attr="disabled"
            class="w-full bg-purple-900 hover:bg-purple-700 text-white font-semibold py-2.5 px-4 rounded-lg transition duration-200 shadow-md hover:shadow-lg cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
            <span wire:loading.remove wire:target="updateSettings">
              Guardar cambios
            </span>
            <span wire:loading wire:target="updateSettings">
              <x-icons.animate.spinner class="size-5 inline" />
              Guardando...
            </span>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
