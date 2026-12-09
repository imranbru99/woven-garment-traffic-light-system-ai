<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Live Sewing Line Board — Woven TLS</title>
    @vite(['resources/css/app.css', 'resources/js/tv-board/tv-board.js'])
</head>
<body class="bg-slate-950 text-white min-h-screen overflow-x-hidden">
<div
    x-data="tvLiveBoard({
        factoryId: @js($factoryId),
        selectedLineId: @js($selectedLineId),
        reverb: @js($reverbConfig)
    })"
    class="p-4 lg:p-6 space-y-5"
>
    {{-- TV Header --}}
    <header class="flex flex-wrap items-center justify-between gap-4 bg-slate-900 border border-slate-800 rounded-2xl px-5 py-4">
        <div class="flex items-center gap-4">
            <div class="flex flex-col gap-1">
                <span class="w-3 h-3 rounded-full bg-red-500"></span>
                <span class="w-3 h-3 rounded-full bg-amber-400"></span>
                <span class="w-3 h-3 rounded-full bg-emerald-500"></span>
            </div>
            <div>
                <h1 class="text-2xl lg:text-3xl font-black tracking-tight">
                    <span x-text="line ? `${line.code} — ${line.name}` : 'Live Line Board'"></span>
                </h1>
                <p class="text-sm text-slate-400" x-show="line">
                    Buyer: <span class="text-slate-200 font-semibold" x-text="line?.buyer || '-'"></span> ·
                    Style: <span class="text-slate-200 font-semibold" x-text="line?.style_no || '-'"></span> ·
                    Target/Hr: <span class="text-emerald-400 font-bold" x-text="line?.target_per_hour || '-'"></span> ·
                    Supervisor: <span class="text-slate-200" x-text="line?.supervisor || '-'"></span>
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            {{-- Traffic Light Counters --}}
            <div class="flex items-center gap-2 text-lg font-black">
                <span class="px-4 py-2 rounded-xl bg-emerald-600/25 border border-emerald-500 text-emerald-300">
                    G: <span x-text="counts.green"></span>
                </span>
                <span class="px-4 py-2 rounded-xl bg-amber-500/25 border border-amber-400 text-amber-300">
                    Y: <span x-text="counts.yellow"></span>
                </span>
                <span class="px-4 py-2 rounded-xl bg-red-600/30 border border-red-500 text-red-200"
                      :class="counts.red > 0 ? 'animate-pulse' : ''">
                    R: <span x-text="counts.red"></span>
                </span>
            </div>

            <select
                @change="switchLine($event.target.value)"
                class="rounded-xl bg-slate-950 border border-slate-700 px-3 py-2 text-sm font-bold"
            >
                @foreach($lines as $l)
                    <option value="{{ $l->id }}" @selected($l->id === $selectedLineId)>{{ $l->code }} — {{ $l->name }}</option>
                @endforeach
            </select>

            <button @click="toggleFullscreen()" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-sm font-bold border border-slate-700">
                ⛶ Fullscreen
            </button>

            <div class="text-xl font-mono font-bold text-slate-300 min-w-[95px] text-right" x-text="clock"></div>
        </div>
    </header>

    {{-- Open Critical Alert Ticker --}}
    <div x-show="openAlerts.length > 0" class="bg-red-950/80 border-2 border-red-500 rounded-2xl px-5 py-3 flex items-center gap-3">
        <span class="px-2.5 py-1 rounded-lg bg-red-600 font-black text-xs uppercase animate-pulse">ACTIVE RED</span>
        <div class="text-sm lg:text-base font-bold text-red-100 truncate" x-text="openAlerts[0]?.message"></div>
    </div>

    {{-- Workstation Line Layout Grid --}}
    <section
        class="grid gap-3"
        :style="`grid-template-columns: repeat(${Math.min(Math.max(line?.layout_columns || 6, 3), 10)}, minmax(0, 1fr))`"
    >
        <template x-for="ws in workstations" :key="ws.id">
            <div
                class="rounded-2xl p-4 border-2 transition-all duration-300 shadow-lg flex flex-col justify-between min-h-[126px]"
                :class="{
                    'bg-emerald-600/25 border-emerald-500': ws.status === 'green',
                    'bg-amber-500/25 border-amber-400': ws.status === 'yellow',
                    'bg-red-600/35 border-red-500 ring-2 ring-red-500/50 animate-pulse': ws.status === 'red',
                    'bg-slate-900 border-slate-700': ws.status === 'idle'
                }"
            >
                <div class="flex items-start justify-between gap-2">
                    <span class="text-xl font-black tracking-tight" x-text="ws.code"></span>
                    <span
                        class="px-2 py-0.5 rounded-md text-[11px] font-black uppercase"
                        :class="{
                            'bg-emerald-500 text-slate-950': ws.status === 'green',
                            'bg-amber-400 text-slate-950': ws.status === 'yellow',
                            'bg-red-600 text-white': ws.status === 'red',
                            'bg-slate-700 text-slate-300': ws.status === 'idle'
                        }"
                        x-text="ws.status"
                    ></span>
                </div>

                <div class="mt-2">
                    <div class="font-bold text-sm truncate" x-text="ws.operator_name || 'Unassigned'"></div>
                    <div class="text-xs text-slate-300 truncate" x-text="ws.operation_name || '-'"></div>
                </div>

                <div class="mt-2 flex items-center justify-between text-[11px] text-slate-300">
                    <span x-text="ws.machine_code || ''"></span>
                    <span x-show="ws.consecutive_reds > 1" class="px-1.5 py-0.5 rounded bg-red-900 text-red-100 font-bold"
                          x-text="`${ws.consecutive_reds}× RED`"></span>
                    <span x-show="ws.overdue" class="text-amber-300 font-bold">DUE</span>
                </div>
            </div>
        </template>
    </section>
</div>
</body>
</html>
