<?php

namespace App\Services\Quality;

use App\Models\Style;
use App\Models\TlsRule;

class RuleResolverService
{
    /**
     * Resolve effective TLS rule with strict specificity precedence:
     * Style-specific > Buyer-specific > Factory default > System config fallback.
     */
    public function resolve(int $factoryId, ?int $buyerId = null, ?int $styleId = null): TlsRule
    {
        if ($styleId !== null && $buyerId === null) {
            $buyerId = Style::withoutGlobalScopes()
                ->where('factory_id', $factoryId)
                ->where('id', $styleId)
                ->value('buyer_id');
        }

        if ($styleId !== null) {
            $styleRule = TlsRule::withoutGlobalScopes()
                ->where('factory_id', $factoryId)
                ->where('style_id', $styleId)
                ->where('is_active', true)
                ->latest('id')
                ->first();

            if ($styleRule) {
                return $styleRule;
            }
        }

        if ($buyerId !== null) {
            $buyerRule = TlsRule::withoutGlobalScopes()
                ->where('factory_id', $factoryId)
                ->where('buyer_id', $buyerId)
                ->whereNull('style_id')
                ->where('is_active', true)
                ->latest('id')
                ->first();

            if ($buyerRule) {
                return $buyerRule;
            }
        }

        $factoryRule = TlsRule::withoutGlobalScopes()
            ->where('factory_id', $factoryId)
            ->whereNull('buyer_id')
            ->whereNull('style_id')
            ->where('is_active', true)
            ->latest('id')
            ->first();

        if ($factoryRule) {
            return $factoryRule;
        }

        return $this->makeFallbackRule($factoryId);
    }

    public function makeFallbackRule(int $factoryId): TlsRule
    {
        $defaults = config('tls.defaults');

        return new TlsRule([
            'factory_id' => $factoryId,
            'name' => 'System Default TLS Rule (7-piece)',
            'sample_size' => (int) ($defaults['sample_size'] ?? 7),
            'yellow_min_defective' => (int) ($defaults['yellow_min_defective'] ?? 1),
            'red_min_defective' => (int) ($defaults['red_min_defective'] ?? 2),
            'critical_defect_triggers_red' => (bool) ($defaults['critical_defect_triggers_red'] ?? true),
            'required_rounds_per_day' => (int) ($defaults['required_rounds_per_day'] ?? 4),
            'green_recheck_minutes' => (int) ($defaults['green_recheck_minutes'] ?? 120),
            'yellow_recheck_minutes' => (int) ($defaults['yellow_recheck_minutes'] ?? 45),
            'red_recheck_minutes' => (int) ($defaults['red_recheck_minutes'] ?? 20),
            'repeated_red_threshold' => (int) ($defaults['repeated_red_threshold'] ?? 2),
            'repeated_red_window_hours' => (int) ($defaults['repeated_red_window_hours'] ?? 24),
            'escalation_l1_minutes' => (int) ($defaults['escalation_l1_minutes'] ?? 15),
            'escalation_l2_minutes' => (int) ($defaults['escalation_l2_minutes'] ?? 30),
            'require_capa_before_red_release' => (bool) ($defaults['require_capa_before_red_release'] ?? true),
            'is_active' => true,
        ]);
    }
}
