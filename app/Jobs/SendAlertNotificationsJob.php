<?php

namespace App\Jobs;

use App\Enums\UserRole;
use App\Models\Alert;
use App\Models\User;
use App\Notifications\RedFlagAlertNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;

class SendAlertNotificationsJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $alertId)
    {
        $this->onQueue('alerts');
    }

    public function handle(): void
    {
        $alert = Alert::withoutGlobalScopes()
            ->with(['line.supervisor', 'line.lineChief'])
            ->find($this->alertId);

        if (! $alert) {
            return;
        }

        $recipients = collect();

        if ($alert->line?->supervisor) {
            $recipients->push($alert->line->supervisor);
        }
        if ($alert->line?->lineChief) {
            $recipients->push($alert->line->lineChief);
        }

        $roles = [UserRole::Supervisor->value, UserRole::LineChief->value];
        if ($alert->escalation_level >= 2 || $alert->alert_type->value === 'repeated_red') {
            $roles[] = UserRole::QualityManager->value;
            $roles[] = UserRole::ProductionManager->value;
        }

        $existingRoles = \Spatie\Permission\Models\Role::query()
            ->whereIn('name', $roles)
            ->pluck('name')
            ->all();

        $roleUsers = empty($existingRoles)
            ? collect()
            : User::query()
                ->where('factory_id', $alert->factory_id)
                ->where('is_active', true)
                ->role($existingRoles)
                ->get();

        $recipients = $recipients->merge($roleUsers)->unique('id');

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new RedFlagAlertNotification($alert));
        }
    }
}
