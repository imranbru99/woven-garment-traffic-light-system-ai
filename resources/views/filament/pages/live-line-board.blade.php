<x-filament-panels::page>
    <div wire:poll.10s class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-2">
                @foreach($this->lines as $line)
                    <button
                        wire:click="$set('selectedLineId', {{ $line->id }})"
                        class="px-4 py-2 rounded-lg text-sm font-bold border transition {{ $selectedLineId === $line->id ? 'bg-emerald-600 text-white border-emerald-500' : 'bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700' }}"
                    >
                        {{ $line->code }} — {{ $line->name }}
                    </button>
                @endforeach
            </div>

            <div class="flex items-center gap-2 text-sm font-bold">
                <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">Green: {{ $this->statusSummary['green'] }}</span>
                <span class="px-3 py-1 rounded-full bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">Yellow: {{ $this->statusSummary['yellow'] }}</span>
                <span class="px-3 py-1 rounded-full bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300">Red: {{ $this->statusSummary['red'] }}</span>
                <a href="{{ route('tv.board', ['line_id' => $selectedLineId]) }}" target="_blank"
                   class="px-3 py-1.5 rounded-lg bg-gray-900 text-white dark:bg-gray-100 dark:text-gray-900">
                    Open TV Fullscreen
                </a>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 lg:grid-cols-6 gap-3">
            @foreach($this->workstations as $ws)
                @php
                    $colorClasses = match($ws->current_status->value) {
                        'green' => 'border-emerald-500 bg-emerald-50 dark:bg-emerald-950/40',
                        'yellow' => 'border-amber-400 bg-amber-50 dark:bg-amber-950/40',
                        'red' => 'border-red-600 bg-red-50 dark:bg-red-950/50 ring-2 ring-red-500/40',
                        default => 'border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-900',
                    };
                @endphp
                <div class="rounded-xl border-2 p-3 {{ $colorClasses }}">
                    <div class="flex items-center justify-between">
                        <span class="font-black text-base">{{ $ws->code }}</span>
                        <span class="text-xs font-bold uppercase px-2 py-0.5 rounded bg-black/10 dark:bg-white/10">
                            {{ $ws->current_status->value }}
                        </span>
                    </div>
                    <div class="mt-2 text-sm font-semibold truncate">{{ $ws->currentOperator?->name ?? 'Unassigned' }}</div>
                    <div class="text-xs text-gray-600 dark:text-gray-400 truncate">{{ $ws->currentOperation?->name ?? '-' }}</div>
                    <div class="mt-2 flex items-center justify-between text-[11px] text-gray-500">
                        <span>{{ $ws->machine?->machine_code ?? '' }}</span>
                        @if($ws->consecutive_reds > 0)
                            <span class="text-red-600 font-bold">{{ $ws->consecutive_reds }}× Red</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-filament-panels::page>
