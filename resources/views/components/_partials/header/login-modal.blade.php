<div x-data x-init="@if ($errors->has('email') || $errors->has('password')) $nextTick(() => $refs.loginDialog.showModal()) @endif">
  <button type="button" @click="$refs.loginDialog.showModal()"
    class="w-full px-3 py-2 inline-flex items-center justify-center gap-2 rounded-lg text-sm font-medium text-white transition-colors hover:bg-white/10">
    <x-icons.user class="size-5" />
    <span>Iniciar sesión</span>
  </button>

  <dialog x-ref="loginDialog" @click.self="$refs.loginDialog.close()"
    class="login-dialog p-0 m-auto w-full max-w-md rounded-2xl text-white border border-sky-900 bg-sky-950 shadow-2xl backdrop:bg-black/50">
    <div x-data @login-modal-open.window="$nextTick(() => $refs.loginDialog.showModal())"
      class="relative px-6 py-8 sm:px-8">
      <button type="button" @click="$refs.loginDialog.close()" aria-label="Cerrar"
        class="absolute right-4 top-4 rounded-lg p-1.75 text-gray-300 transition-colors hover:bg-sky-500 hover:text-gray-700">
        <x-icons.x class="size-5" />
      </button>
      <div class="mb-7 text-center">
        <h2 class="text-2xl font-bold tracking-tight">¡Bienvenido!</h2>
        <p class="mt-2 text-sm text-gray-300">
          Iniciá sesión para continuar con tu compra.
        </p>
      </div>
      <x-auth-session-status class="mb-4" :status="session('status')" />
      <form method="POST" action="{{ route('login') }}">
        @csrf
        <div>
          <x-input-label for="login-email" value="Correo electrónico"
            class="mb-1.5 text-sm font-medium text-slate-700" />
          <input id="login-email" type="email" name="email" value="{{ old('email') }}" required autofocus
            autocomplete="username" placeholder="ejemplo@correo.com"
            class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 shadow-sm outline-none transition duration-200 hover:border-slate-400 focus:border-sky-600 focus:ring-2 focus:ring-sky-600/20 disabled:cursor-not-allowed disabled:bg-slate-100" />
          <x-input-error :messages="$errors->get('email')" class="mt-1.5 text-sm" />
        </div>
        <div class="mt-4">
          <x-input-label for="login-password" value="Contraseña" class="mb-1.5 text-sm font-medium text-slate-700" />
          <input id="login-password" type="password" name="password" required autocomplete="current-password"
            placeholder="Ingresá tu contraseña"
            class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 shadow-sm outline-none transition duration-200 hover:border-slate-400 focus:border-sky-600 focus:ring-2 focus:ring-sky-600/20 disabled:cursor-not-allowed disabled:bg-slate-100" />
          <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-sm" />
        </div>
        <div class="mt-4 flex items-center justify-between">
          <x-inputs.checkbox :labelFor="'login-remember'" name="remember">
            <span class="text-sm text-gray-300">
              Recordarme
            </span>
          </x-inputs.checkbox>
        </div>
        @if (Route::has('password.request'))
          <div class="mt-4 text-center">
            <a href="{{ route('password.request') }}"
              class="text-sm text-gray-400 underline-offset-4 hover:text-gray-300 hover:underline">
              ¿Olvidaste tu contraseña?
            </a>
          </div>
        @endif
        <div class="mt-6">
          <x-primary-button class="w-full justify-center py-3 cursor-pointer">
            Iniciar sesión
          </x-primary-button>
        </div>
      </form>
      <div class="mt-6 border-t border-gray-300 pt-5 text-center">
        <p class="text-sm text-gray-300">
          ¿Todavía no tenés una cuenta?
          <a href="{{ route('register') }}" class="font-semibold text-indigo-400 hover:text-indigo-500" wire:navigate>
            Registrate
          </a>
        </p>
      </div>
    </div>
  </dialog>
</div>

@push('styles-app')
  <style>
    .login-dialog {
      opacity: 0;
      transform: translateY(12px) scale(0.98);
      transition:
        opacity 200ms ease,
        transform 200ms ease,
        display 200ms allow-discrete,
        overlay 200ms allow-discrete;
    }

    .login-dialog[open] {
      opacity: 1;
      transform: translateY(0) scale(1);
    }

    .login-dialog::backdrop {
      background-color: rgb(0 0 0 / 0.5);
      opacity: 0;
      transition: opacity 200ms ease;
    }

    .login-dialog[open]::backdrop {
      opacity: 1;
    }

    @starting-style {
      .login-dialog[open] {
        opacity: 0;
        transform: translateY(12px) scale(0.98);
      }

      .login-dialog[open]::backdrop {
        opacity: 0;
      }
    }
  </style>
@endpush
