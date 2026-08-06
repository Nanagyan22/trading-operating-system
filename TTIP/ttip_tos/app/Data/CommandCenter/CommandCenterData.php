<?php

namespace App\Data\CommandCenter;

final readonly class CommandCenterData
{
    public function __construct(
        public MissionData $mission,
        public AccountHealthData $accountHealth,
        public DecisionEngineData $decisionEngine,
        public SessionData $session,
        public CapitalAllocationData $capitalAllocation,
        public RiskRadarData $riskRadar,
        public ConfidenceEngineData $confidenceEngine,
        public RecoveryEngineData $recoveryEngine,
        public StrategyEngineData $strategyEngine,
        public LiveTradeEngineData $liveTradeEngine,
        public PerformanceData $performance,
        public CopilotData $copilot,
    ) {}
}
