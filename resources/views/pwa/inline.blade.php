<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $locale) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <meta name="theme-color" content="#059669">
    <title>{{ __('tls.pwa.title') }} — Woven TLS</title>
    <link rel="manifest" href="/pwa/manifest.webmanifest">
    @vite(['resources/css/app.css', 'resources/js/pwa/inline-pwa.js'])
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen antialiased selection:bg-emerald-500 selection:text-white">
<div
    x-data="inlineQcPwa({ locale: @js($locale), csrfToken: @js(csrf_token()) })"
    class="max-w-4xl mx-auto pb-24"
>
    {{-- Top Bar --}}
    <header class="sticky top-0 z-30 bg-slate-900/95 backdrop-blur border-b border-slate-800 px-4 py-3 flex items-center justify-between gap-2">
        <div class="flex items-center gap-3">
            <img src="/pwa/icon.svg" alt="TLS" class="w-9 h-9 rounded-lg">
            <div>
                <h1 class="text-base font-bold leading-tight">{{ __('tls.pwa.title') }}</h1>
                <p class="text-xs text-slate-400">{{ $user->name }}</p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            {{-- Online / Offline Pill --}}
            <span
                class="px-2.5 py-1 rounded-full text-xs font-semibold flex items-center gap-1.5"
                :class="online ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/40' : 'bg-amber-500/20 text-amber-300 border border-amber-500/40'"
            >
                <span class="w-2 h-2 rounded-full" :class="online ? 'bg-emerald-400' : 'bg-amber-400 animate-pulse'"></span>
                <span x-text="online ? @js(__('tls.pwa.online_mode')) : @js(__('tls.pwa.offline_mode'))"></span>
            </span>

            {{-- Pending Sync Button --}}
            <button
                x-show="pendingQueue.length > 0"
                @click="syncPending()"
                :disabled="!online || syncing"
                class="px-3 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-500 disabled:opacity-50 text-xs font-bold"
            >
                <span x-text="syncing ? 'Syncing…' : `Sync (${pendingQueue.length})`"></span>
            </button>

            {{-- Language Switcher --}}
            <a href="{{ route('locale.switch', $locale === 'bn' ? 'en' : 'bn') }}"
               class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs font-semibold border border-slate-700">
                {{ $locale === 'bn' ? 'EN' : 'বাংলা' }}
            </a>

            <a href="/admin" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs font-semibold border border-slate-700">
                Admin
            </a>
        </div>
    </header>

    {{-- Toast Notification --}}
    <div x-show="toastMessage" x-transition class="fixed bottom-4 left-1/2 -translate-x-1/2 z-50 w-[92%] max-w-md">
        <div
            class="px-4 py-3 rounded-xl shadow-2xl font-semibold text-sm text-center border"
            :class="toastTone === 'error' ? 'bg-red-950/95 border-red-500 text-red-100' : 'bg-emerald-950/95 border-emerald-500 text-emerald-100'"
            x-text="toastMessage"
        ></div>
    </div>

    <main class="p-4 space-y-4">
        {{-- Step 1: QR Scanner / Manual Lookup / Line Picker --}}
        <section class="bg-slate-900 border border-slate-800 rounded-2xl p-4 space-y-3">
            <div class="flex flex-wrap gap-2">
                <button
                    @click="toggleScanner()"
                    class="flex-1 min-w-[160px] py-3.5 px-4 rounded-xl font-bold text-base flex items-center justify-center gap-2 transition"
                    :class="scanning ? 'bg-red-600 hover:bg-red-500' : 'bg-emerald-600 hover:bg-emerald-500'"
                >
                    <span x-text="scanning ? 'Stop Camera QR' : @js(__('tls.pwa.scan_qr'))"></span>
                </button>

                <form @submit.prevent="resolveCode()" class="flex-1 min-w-[200px] flex gap-2">
                    <input
                        x-model="qrInput"
                        type="text"
                        placeholder="{{ __('tls.pwa.manual_code') }}"
                        class="flex-1 rounded-xl bg-slate-950 border border-slate-700 px-3.5 py-3 text-base focus:border-emerald-500 focus:outline-none"
                    >
                    <button type="submit" class="px-4 rounded-xl bg-slate-800 hover:bg-slate-700 font-bold border border-slate-700">
                        Go
                    </button>
                </form>
            </div>

            <div x-show="scanning" class="rounded-xl overflow-hidden bg-black border border-slate-700">
                <div id="qr-reader" class="w-full max-w-sm mx-auto"></div>
            </div>

            {{-- Line Selector Tabs --}}
            <div class="flex gap-2 overflow-x-auto pb-1">
                <template x-for="line in lines" :key="line.id">
                    <button
                        @click="selectedLineId = line.id"
                        class="px-4 py-2.5 rounded-xl font-bold text-sm whitespace-nowrap border transition"
                        :class="Number(selectedLineId) === Number(line.id)
                            ? 'bg-emerald-600 border-emerald-400 text-white'
                            : 'bg-slate-950 border-slate-800 text-slate-300 hover:bg-slate-800'"
                        x-text="`${line.code} · ${line.name}`"
                    ></button>
                </template>
            </div>

            {{-- Workstation Quick Tap Grid --}}
            <div class="grid grid-cols-3 sm:grid-cols-5 md:grid-cols-6 gap-2 max-h-48 overflow-y-auto pr-1">
                <template x-for="ws in filteredWorkstations" :key="ws.id">
                    <button
                        @click="selectWorkstation(ws)"
                        class="p-2.5 rounded-xl border-2 text-left transition active:scale-95"
                        :class="[
                            activeWorkstation?.id === ws.id ? 'ring-2 ring-white scale-[1.02]' : '',
                            ws.current_status === 'red' ? 'bg-red-600/25 border-red-500 text-red-100' :
                            ws.current_status === 'yellow' ? 'bg-amber-500/25 border-amber-400 text-amber-100' :
                            ws.current_status === 'green' ? 'bg-emerald-600/25 border-emerald-500 text-emerald-100' :
                            'bg-slate-800/70 border-slate-700 text-slate-300'
                        ]"
                    >
                        <div class="font-extrabold text-sm" x-text="ws.code"></div>
                        <div class="text-[11px] truncate opacity-85" x-text="ws.operator?.name || 'Unassigned'"></div>
                    </button>
                </template>
            </div>
        </section>

        {{-- Step 2: Fast <20s Inspection Card --}}
        <section x-show="activeWorkstation" x-transition class="bg-slate-900 border border-slate-800 rounded-2xl p-4 space-y-4">
            {{-- Live Traffic Light Preview Header --}}
            <div
                class="rounded-2xl p-4 flex items-center justify-between border-2 transition-colors"
                :class="{
                    'bg-emerald-600/25 border-emerald-500': previewStatus === 'green',
                    'bg-amber-500/25 border-amber-400': previewStatus === 'yellow',
                    'bg-red-600/30 border-red-500': previewStatus === 'red'
                }"
            >
                <div>
                    <div class="text-xs uppercase tracking-wider font-bold opacity-80">
                        <span x-text="activeWorkstation?.code"></span> ·
                        <span x-text="activeWorkstation?.machine?.machine_code || 'No Machine'"></span>
                    </div>
                    <div class="text-xl font-black" x-text="activeWorkstation?.operator?.name || 'No Operator'"></div>
                    <div class="text-xs text-slate-300" x-text="activeWorkstation?.operation?.name || 'General Sewing'"></div>
                </div>
                <div class="text-right">
                    <div
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl font-black text-lg uppercase shadow-lg"
                        :class="{
                            'bg-emerald-600 text-white': previewStatus === 'green',
                            'bg-amber-500 text-slate-950': previewStatus === 'yellow',
                            'bg-red-600 text-white animate-pulse': previewStatus === 'red'
                        }"
                    >
                        <span x-text="previewStatus"></span>
                    </div>
                    <div class="mt-1.5 flex gap-1 justify-end">
                        <button
                            @click="inspectionType = 'routine'"
                            class="px-2.5 py-1 rounded-lg text-xs font-bold"
                            :class="inspectionType === 'routine' ? 'bg-slate-100 text-slate-950' : 'bg-slate-800 text-slate-400'"
                        >{{ __('tls.pwa.routine') }}</button>
                        <button
                            @click="inspectionType = 'reinspection'"
                            class="px-2.5 py-1 rounded-lg text-xs font-bold"
                            :class="inspectionType === 'reinspection' ? 'bg-sky-500 text-white' : 'bg-slate-800 text-slate-400'"
                        >{{ __('tls.pwa.reinspection') }}</button>
                    </div>
                </div>
            </div>

            {{-- Checked & Defective Large Touch Controls --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="bg-slate-950 border border-slate-800 rounded-xl p-3">
                    <label class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('tls.pwa.checked_pieces') }}</label>
                    <div class="mt-2 flex items-center gap-2">
                        <button @click="checkedPieces = Math.max(1, checkedPieces - 1)" class="w-14 h-14 rounded-xl bg-slate-800 hover:bg-slate-700 text-2xl font-black">−</button>
                        <input x-model.number="checkedPieces" type="number" min="1" class="flex-1 h-14 text-center text-2xl font-black bg-slate-900 border border-slate-700 rounded-xl">
                        <button @click="checkedPieces++" class="w-14 h-14 rounded-xl bg-slate-800 hover:bg-slate-700 text-2xl font-black">+</button>
                    </div>
                </div>

                <div class="bg-slate-950 border border-slate-800 rounded-xl p-3">
                    <label class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('tls.pwa.defective_pieces') }}</label>
                    <div class="mt-2 grid grid-cols-5 gap-2">
                        <button @click="setDefective(0)" class="h-14 rounded-xl font-black text-xl border-2" :class="defectivePieces === 0 ? 'bg-emerald-600 border-emerald-300 text-white' : 'bg-slate-900 border-slate-700'">0</button>
                        <button @click="setDefective(1)" class="h-14 rounded-xl font-black text-xl border-2" :class="defectivePieces === 1 ? 'bg-amber-500 border-amber-200 text-slate-950' : 'bg-slate-900 border-slate-700'">1</button>
                        <button @click="setDefective(2)" class="h-14 rounded-xl font-black text-xl border-2" :class="defectivePieces === 2 ? 'bg-red-600 border-red-300 text-white' : 'bg-slate-900 border-slate-700'">2</button>
                        <button @click="setDefective(3)" class="h-14 rounded-xl font-black text-xl border-2" :class="defectivePieces === 3 ? 'bg-red-600 border-red-300 text-white' : 'bg-slate-900 border-slate-700'">3</button>
                        <button @click="setDefective(defectivePieces + 1)" class="h-14 rounded-xl font-black text-xl bg-slate-800 hover:bg-slate-700">+</button>
                    </div>
                </div>
            </div>

            {{-- Defect Code Quick-Tap Pad --}}
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <label class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('tls.pwa.select_defects') }}</label>
                    <button x-show="Object.keys(selectedDefects).length > 0" @click="selectedDefects = {}" class="text-xs text-red-400 underline">Clear defects</button>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                    <template x-for="defect in defects" :key="defect.id">
                        <button
                            @click="tapDefect(defect.id)"
                            class="p-3 rounded-xl border text-left transition active:scale-95 relative"
                            :class="[
                                selectedDefects[defect.id] ? 'ring-2 ring-white bg-slate-800' : 'bg-slate-950',
                                defect.severity === 'critical' ? 'border-red-500/70' :
                                defect.severity === 'major' ? 'border-amber-500/60' : 'border-sky-500/50'
                            ]"
                        >
                            <div class="flex items-center justify-between gap-1">
                                <span class="text-xs font-black tracking-wide"
                                      :class="defect.severity === 'critical' ? 'text-red-400' : defect.severity === 'major' ? 'text-amber-400' : 'text-sky-400'"
                                      x-text="defect.code"></span>
                                <span
                                    x-show="selectedDefects[defect.id]"
                                    class="px-2 py-0.5 rounded-full text-xs font-black bg-red-600 text-white"
                                    x-text="`×${selectedDefects[defect.id]}`"
                                ></span>
                            </div>
                            <div class="text-sm font-semibold leading-snug mt-0.5"
                                 x-text="(locale === 'bn' && defect.name_bn) ? defect.name_bn : defect.name"></div>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Bundle No & Photo Capture --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <input
                    x-model="bundleNo"
                    type="text"
                    placeholder="{{ __('tls.pwa.bundle_no') }} (e.g. BDL-104)"
                    class="rounded-xl bg-slate-950 border border-slate-700 px-4 py-3 text-base"
                >
                <label class="flex items-center justify-center gap-2 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 px-4 py-3 font-bold cursor-pointer">
                    <span>📷 {{ __('tls.pwa.add_photo') }}</span>
                    <input type="file" accept="image/*" capture="environment" class="hidden" @change="handlePhotoChange($event)">
                </label>
            </div>

            <div x-show="photoPreviewUrl" class="flex items-center gap-3 bg-slate-950 p-2 rounded-xl border border-slate-800">
                <img :src="photoPreviewUrl" class="w-16 h-16 object-cover rounded-lg">
                <span class="text-xs text-slate-300 flex-1">Compressed defect photo attached</span>
                <button @click="clearPhoto()" class="px-3 py-1.5 rounded-lg bg-red-900/60 text-red-200 text-xs font-bold">Remove</button>
            </div>

            {{-- Huge One-Tap Submit Button --}}
            <button
                @click="submitInspection()"
                class="w-full py-5 rounded-2xl font-black text-xl shadow-xl transition active:scale-[0.98]"
                :class="{
                    'bg-emerald-600 hover:bg-emerald-500 text-white': previewStatus === 'green',
                    'bg-amber-500 hover:bg-amber-400 text-slate-950': previewStatus === 'yellow',
                    'bg-red-600 hover:bg-red-500 text-white': previewStatus === 'red'
                }"
            >
                {{ __('tls.pwa.submit') }} — <span class="uppercase" x-text="previewStatus"></span>
            </button>
        </section>
    </main>
</div>
</body>
</html>
