<?php

namespace App\Data\CommandCenter;

final readonly class MissionData
{
    public function __construct(
        public string $currentSession,
        public int $currentSignal,
        public int $totalSignals,
        public string $nextEntry,
        public string $currencyPair,
        public string $direction,
        public string $currentMode,
        public float $confidence,
        public float $missionProgress,
        public string $expectedFinish,
    ) {}

    public static function empty(): self
    {
        return new self(
            currentSession: 'Waiting...',
            currentSignal: 0,
            totalSignals: 0,
            nextEntry: '--:--',
            currencyPair: '---',
            direction: '---',
            currentMode: 'Initializing',
            confidence: 0.0,
            missionProgress: 0.0,
            expectedFinish: '--:--',
        );
    }
}
