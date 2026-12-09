<?php

namespace App\Enums;

enum AiFeature: string
{
    case DailySummary = 'daily_summary';
    case RiskScore = 'risk_score';
    case CapaSuggestion = 'capa_suggestion';
    case ManagerQa = 'manager_qa';
    case DefectVision = 'defect_vision';
}
