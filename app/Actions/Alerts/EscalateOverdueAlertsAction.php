<?php

namespace App\Actions\Alerts;

use App\Enums\AlertStatus;
use App\Enums\AlertType;
use App\Events\AlertEscalated;
use App\Jobs\SendAlertNotificationsJob;
use App\Models\Alert;
use App\Services\Quality\RuleResolverService;

class EscalateOverdueAlertsAction
{
    public function __construct(private readonly RuleResolverService $ruleResolver) {}

    public function execute(): int
    {
        $escalatedCount = 0;

        $openAlerts = Alert::withoutGlobalScopes()
            ->whereIn('status', [AlertStatus::Open->value, AlertStatus::Escalated->value])
            ->whereIn('alert_type', [AlertType::RedFlag->value, AlertType::RepeatedRed->value])
            ->where('escalation_level', '<', 2)
            ->get();

        foreach ($openAlerts as $alert) {
            $rule = $this->ruleResolver->resolve((int) $alert->factory_id);
            $elapsedMinutes = $alert->created_at->diffInMinutes(now());

            $targetLevel = $alert->escalation_level;
            if ($elapsedMinutes >= $rule->escalation_l2_minutes && $alert->escalation_level < 2) {
                $targetLevel = 2;
            } elseif ($elapsedMinutes >= $rule->escalation_l1_minutes && $alert->escalation_level < 1) {
                $targetLevel = 1;
            }

            if ($targetLevel > $alert->escalation_level) {
                $alert->update([
                    'status' => AlertStatus::Escalated,
                    'escalation_level' => $targetLevel,
                    'escalated_at' => now(),
                ]);

                event(new AlertEscalated($alert->fresh()));
                SendAlertNotificationsJob::dispatch($alert->id);
                $escalatedCount++;
            }
        }

        return $escalatedCount;
    }
}
