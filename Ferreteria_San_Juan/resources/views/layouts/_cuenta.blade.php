{{-- Usuario con sesión y botón para salir. --}}
<div class="border-t border-acero-claro p-3">
    <p class="px-3 text-slate-200">{{ auth()->user()->name }}</p>
    <p class="mb-2 px-3 text-sm text-slate-400">{{ auth()->user()->rol?->nombre }}</p>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="btn w-full border-slate-500 text-slate-100 hover:bg-acero-claro">Cerrar sesión</button>
    </form>
</div>
