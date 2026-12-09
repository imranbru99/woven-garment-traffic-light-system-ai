<x-filament-panels::page>
    <div class="space-y-6">
        <div class="flex flex-wrap items-end gap-4 bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800">
            <div>
                <label class="block text-xs font-bold mb-1">From Date</label>
                <input type="date" wire:model.live="fromDate" class="rounded-lg border-gray-300 dark:bg-gray-800 dark:border-gray-700 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">To Date</label>
                <input type="date" wire:model.live="toDate" class="rounded-lg border-gray-300 dark:bg-gray-800 dark:border-gray-700 text-sm">
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('exports.summary.pdf', ['from' => $fromDate, 'to' => $toDate]) }}"
                   class="px-4 py-2 rounded-lg bg-red-600 text-white text-sm font-bold hover:bg-red-500">
                    Export PDF
                </a>
                <a href="{{ route('exports.summary.excel', ['from' => $fromDate, 'to' => $toDate]) }}"
                   class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-bold hover:bg-emerald-500">
                    Export Excel (.xlsx)
                </a>
            </div>
            @if($this->buyers->isNotEmpty())
                <div class="flex items-end gap-2 ml-auto">
                    <div>
                        <label class="block text-xs font-bold mb-1">Buyer Audit Pack</label>
                        <select wire:model.live="selectedBuyerId" class="rounded-lg border-gray-300 dark:bg-gray-800 dark:border-gray-700 text-sm">
                            @foreach($this->buyers as $buyer)
                                <option value="{{ $buyer->id }}">{{ $buyer->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if($selectedBuyerId)
                        <a href="{{ route('exports.buyer-audit.pdf', ['buyerId' => $selectedBuyerId, 'from' => $fromDate, 'to' => $toDate]) }}"
                           class="px-3 py-2 rounded-lg bg-sky-600 text-white text-sm font-bold hover:bg-sky-500">
                            Buyer Audit PDF
                        </a>
                    @endif
                </div>
            @endif
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 dark:bg-gray-800 text-xs uppercase">
                    <tr>
                        <th class="px-4 py-3">Line</th>
                        <th class="px-3 py-3">Green</th>
                        <th class="px-3 py-3">Yellow</th>
                        <th class="px-3 py-3">Red</th>
                        <th class="px-3 py-3">DHU</th>
                        <th class="px-3 py-3">RFT %</th>
                        <th class="px-3 py-3">Target</th>
                        <th class="px-3 py-3">Actual</th>
                        <th class="px-3 py-3">Eff %</th>
                        <th class="px-3 py-3">Downtime</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                    @foreach($this->linePerformance as $row)
                        <tr>
                            <td class="px-4 py-2.5 font-bold">{{ $row['line_code'] }} — {{ $row['line_name'] }}</td>
                            <td class="px-3 py-2.5 text-emerald-600 font-bold">{{ $row['green_count'] }}</td>
                            <td class="px-3 py-2.5 text-amber-600 font-bold">{{ $row['yellow_count'] }}</td>
                            <td class="px-3 py-2.5 text-red-600 font-bold">{{ $row['red_count'] }}</td>
                            <td class="px-3 py-2.5">{{ $row['dhu'] }}</td>
                            <td class="px-3 py-2.5">{{ $row['rft_pct'] }}%</td>
                            <td class="px-3 py-2.5">{{ $row['target_qty'] }}</td>
                            <td class="px-3 py-2.5">{{ $row['actual_qty'] }}</td>
                            <td class="px-3 py-2.5">{{ $row['efficiency_pct'] }}%</td>
                            <td class="px-3 py-2.5">{{ $row['downtime_minutes'] }}m</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4">
            <h3 class="font-bold text-base mb-3">Top Defects Pareto</h3>
            <div class="space-y-2">
                @foreach($this->paretoDefects as $defect)
                    <div class="flex items-center gap-3 text-sm">
                        <span class="w-16 font-mono font-bold">{{ $defect['code'] }}</span>
                        <span class="w-48 truncate">{{ $defect['name'] }}</span>
                        <div class="flex-1 bg-gray-100 dark:bg-gray-800 rounded-full h-3 overflow-hidden">
                            <div class="bg-red-500 h-3" style="width: {{ min(100, $defect['share_pct']) }}%"></div>
                        </div>
                        <span class="w-24 text-right font-semibold">{{ $defect['count'] }} ({{ $defect['share_pct'] }}%)</span>
                        <span class="w-16 text-right text-xs text-gray-500">Σ {{ $defect['cumulative_pct'] }}%</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-filament-panels::page>
