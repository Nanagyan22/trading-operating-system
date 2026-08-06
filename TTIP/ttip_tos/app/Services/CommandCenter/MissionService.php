<?php

namespace App\Services\CommandCenter;

use App\Data\CommandCenter\MissionData;

class MissionService
{
    /**
     * Return the current mission DTO.
     *
     * IMPORTANT:
     * This service is an orchestration layer only.
     *
     * It MUST NOT calculate business logic.
     * It MUST NOT duplicate TTIP Analytics.
     * It MUST NOT duplicate TOS decisions.
     *
     * In production this service will consume the Python
     * RuntimeDecisionSnapshot / DecisionPackage and simply
     * map those values into MissionData.
     */
    public function current(): MissionData
    {
        return MissionData::empty();
    }
}
