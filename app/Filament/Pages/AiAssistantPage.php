<?php

namespace App\Filament\Pages;

use App\Models\AiDailySummary;
use App\Models\AiQaConversation;
use App\Models\AiRiskAssessment;
use App\Services\Ai\AiBudgetGuard;
use App\Services\Ai\ManagerQaService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use UnitEnum;

class AiAssistantPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-sparkles';

    protected static string|UnitEnum|null $navigationGroup = 'Reports & AI';

    protected static ?string $navigationLabel = 'AI Quality Advisor';

    protected static ?string $slug = 'ai-advisor';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.ai-assistant';

    public string $question = '';

    public string $locale = 'en';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('ai.view') ?? false;
    }

    public function mount(): void
    {
        $this->locale = auth()->user()?->locale ?: 'en';
    }

    public function askQuestion(): void
    {
        if (trim($this->question) === '') {
            return;
        }

        $user = auth()->user();
        abort_unless($user && $user->can('ai.ask'), 403);

        $factoryId = (int) ($user->factory_id ?: 1);
        app(ManagerQaService::class)->ask($user, $factoryId, $this->question, $this->locale);

        $this->question = '';
        Notification::make()->title('AI response generated using safe query tools')->success()->send();
    }

    public function getBudgetProperty(): array
    {
        $factoryId = (int) (auth()->user()?->factory_id ?: 1);
        $guard = app(AiBudgetGuard::class);

        return [
            'spend' => round($guard->monthlySpendUsd($factoryId), 4),
            'limit' => $guard->monthlyBudgetUsd($factoryId),
        ];
    }

    public function getConversationsProperty(): Collection
    {
        return AiQaConversation::query()->latest('created_at')->limit(8)->get();
    }

    public function getRiskScoresProperty(): Collection
    {
        return AiRiskAssessment::query()->orderByDesc('risk_score')->limit(10)->get();
    }

    public function getDailySummariesProperty(): Collection
    {
        return AiDailySummary::query()->with('line')->latest('summary_date')->limit(6)->get();
    }
}
