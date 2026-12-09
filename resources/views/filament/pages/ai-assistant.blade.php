<x-filament-panels::page>
    <div class="space-y-6">
        <div class="rounded-xl border border-emerald-500/30 bg-emerald-50 dark:bg-emerald-950/30 p-4 flex flex-wrap items-center justify-between gap-2 text-sm">
            <div>
                <strong>Advisory AI Only:</strong> Operator names are anonymized before external calls, only predefined safe query tools are executed (no AI-written SQL), and AI never overrides Traffic Light colours.
            </div>
            <div class="font-mono font-bold">
                Monthly AI Spend: ${{ number_format($this->budget['spend'], 4) }} / ${{ number_format($this->budget['limit'], 2) }}
            </div>
        </div>

        <form wire:submit="askQuestion" class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4 space-y-3">
            <label class="block text-sm font-bold">Ask Quality & Production Question (English or বাংলা)</label>
            <div class="flex flex-wrap gap-2">
                <input
                    wire:model="question"
                    type="text"
                    placeholder="e.g. Which line had the highest DHU and top defects this week?"
                    class="flex-1 min-w-[260px] rounded-lg border-gray-300 dark:bg-gray-800 dark:border-gray-700 text-sm"
                >
                <select wire:model="locale" class="rounded-lg border-gray-300 dark:bg-gray-800 dark:border-gray-700 text-sm">
                    <option value="en">English</option>
                    <option value="bn">বাংলা</option>
                </select>
                <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 text-white font-bold text-sm hover:bg-emerald-500">
                    Ask Advisor
                </button>
            </div>
        </form>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4 space-y-3">
                <h3 class="font-bold text-base">Recent Manager Q&A</h3>
                @forelse($this->conversations as $conv)
                    <div class="p-3 rounded-lg bg-gray-50 dark:bg-gray-800/60 space-y-1 text-sm">
                        <div class="font-bold">Q: {{ $conv->question }}</div>
                        <div class="whitespace-pre-line text-gray-700 dark:text-gray-300">{{ $conv->answer }}</div>
                        <div class="text-[11px] text-gray-500">Tools: {{ implode(', ', $conv->tool_calls_used ?? []) }}</div>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">No questions asked yet.</p>
                @endforelse
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4 space-y-3">
                <h3 class="font-bold text-base">Red-Risk Assessments</h3>
                @forelse($this->riskScores as $risk)
                    <div class="p-3 rounded-lg border border-gray-200 dark:border-gray-800 text-sm">
                        <div class="flex items-center justify-between">
                            <span class="font-bold uppercase">{{ $risk->target_type }} #{{ $risk->target_id }}</span>
                            <span class="px-2 py-0.5 rounded font-bold text-xs {{ $risk->risk_level === 'high' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800' }}">
                                Score: {{ $risk->risk_score }} ({{ $risk->risk_level }})
                            </span>
                        </div>
                        <ul class="mt-1 list-disc list-inside text-xs text-gray-600 dark:text-gray-400">
                            @foreach($risk->reasons ?? [] as $reason)
                                <li>{{ $reason }}</li>
                            @endforeach
                        </ul>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">{{ __('tls.ai.not_enough_data') }}</p>
                @endforelse
            </div>
        </div>
    </div>
</x-filament-panels::page>
