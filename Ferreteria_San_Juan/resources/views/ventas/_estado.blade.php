<span class="rounded px-1.5 py-0.5 text-xs {{ $estado?->nombre === 'Pagada' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">{{ $estado?->nombre ?? '—' }}</span>
