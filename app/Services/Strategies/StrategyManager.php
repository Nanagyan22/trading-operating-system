<?php

declare(strict_types=1);

namespace App\Services\Strategies;

use App\Contracts\StrategyInterface;
use App\DTOs\SignalDTO;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * StrategyManager — Factory and Registry for all strategy implementations.
 *
 * This is the ONLY entry point the application uses to obtain a strategy instance.
 * Resolves through the Laravel IoC container for full dependency injection support.
 *
 * Adding a new strategy:
 *   1. Implement StrategyInterface.
 *   2. Add one entry to config/strategies.php.
 *   3. Done. Zero core code changes.
 *
 * @package App\Services\Strategies
 */
final class StrategyManager
{
    /**
     * Cache of resolved strategy instances within the request lifecycle.
     *
     * @var array<string, StrategyInterface>
     */
    private array $resolved = [];

    /**
     * @param  Container  $container    Laravel IoC container.
     * @param  array<string, class-string<StrategyInterface>>  $strategyMap
     */
    public function __construct(
        private readonly Container $container,
        private readonly array     $strategyMap,
    ) {}

    // -------------------------------------------------------------------------
    // Resolution
    // -------------------------------------------------------------------------

    /**
     * Resolve and return a strategy instance by its identifier.
     *
     * @param  string  $identifier  e.g., 'lorenzo_vip', 'simulator'
     * @return StrategyInterface
     * @throws InvalidArgumentException
     */
    public function strategy(string $identifier): StrategyInterface
    {
        if (isset($this->resolved[$identifier])) {
            return $this->resolved[$identifier];
        }

        $class = $this->strategyMap[$identifier]
            ?? throw new InvalidArgumentException(
                "Strategy [{$identifier}] is not registered. Available: "
                . implode(', ', array_keys($this->strategyMap))
            );

        if (!class_exists($class)) {
            throw new InvalidArgumentException(
                "Strategy class [{$class}] does not exist."
            );
        }

        $instance = $this->container->make($class);

        if (!($instance instanceof StrategyInterface)) {
            throw new InvalidArgumentException(
                "Class [{$class}] must implement " . StrategyInterface::class
            );
        }

        $this->resolved[$identifier] = $instance;

        return $instance;
    }

    // -------------------------------------------------------------------------
    // Registry Queries
    // -------------------------------------------------------------------------

    /**
     * Return all registered strategies as a Collection of metadata arrays.
     * Used by StrategyController to populate the UI without instantiation cost.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getAvailableStrategies(): Collection
    {
        return collect($this->strategyMap)
            ->map(function (string $class, string $identifier): array {
                return $this->buildStrategyMetadata($identifier, $class);
            })
            ->values();
    }

    /**
     * Fetch signals from all registered and active strategies for a given user.
     * Aggregates results across all strategies into a single collection.
     *
     * @param  int                   $userId
     * @param  array<string, mixed>  $options
     * @return Collection<int, SignalDTO>
     */
    public function fetchAllSignals(int $userId, array $options = []): Collection
    {
        return collect($this->strategyMap)
            ->keys()
            ->flatMap(function (string $identifier) use ($userId, $options): Collection {
                try {
                    $strategy = $this->strategy($identifier);

                    if (!$strategy->isActive()) {
                        return collect();
                    }

                    return $strategy->fetchSignals($userId, $options);
                } catch (\Throwable $e) {
                    // Log but never crash — one failing strategy must not block others
                    logger()->error("StrategyManager: Failed to fetch signals from [{$identifier}]", [
                        'error'      => $e->getMessage(),
                        'user_id'    => $userId,
                        'identifier' => $identifier,
                    ]);

                    return collect();
                }
            });
    }

    /**
     * Fetch signals from a specific strategy only.
     *
     * @param  string                $identifier
     * @param  int                   $userId
     * @param  array<string, mixed>  $options
     * @return Collection<int, SignalDTO>
     */
    public function fetchSignalsFrom(
        string $identifier,
        int    $userId,
        array  $options = []
    ): Collection {
        return $this->strategy($identifier)->fetchSignals($userId, $options);
    }

    /**
     * Check whether a strategy identifier is registered.
     */
    public function has(string $identifier): bool
    {
        return array_key_exists($identifier, $this->strategyMap);
    }

    /**
     * Return all registered strategy identifiers.
     *
     * @return array<int, string>
     */
    public function getRegisteredIdentifiers(): array
    {
        return array_keys($this->strategyMap);
    }

    /**
     * Flush resolved instances — primarily for testing.
     */
    public function flush(): void
    {
        $this->resolved = [];
    }

    // -------------------------------------------------------------------------
    // Internal Helpers
    // -------------------------------------------------------------------------

    /**
     * Build UI-facing metadata for a strategy using config/strategies.php.
     * Avoids instantiating the class just to get display data.
     *
     * @param  string  $identifier
     * @param  string  $class
     * @return array<string, mixed>
     */
    private function buildStrategyMetadata(string $identifier, string $class): array
    {
        $config = config("strategies.integrations.{$identifier}", []);

        return [
            'identifier'            => $identifier,
            'class'                 => $class,
            'display_name'          => $config['display_name']          ?? $this->formatIdentifier($identifier),
            'description'           => $config['description']           ?? 'No description available.',
            'author'                => $config['author']                ?? 'Unknown',
            'source_type'           => $config['source_type']           ?? 'unknown',
            'is_active'             => $config['is_active']             ?? true,
            'requires_configuration'=> $config['requires_configuration'] ?? false,
            'supported_assets'      => $config['supported_assets']      ?? [],
            'supported_durations'   => $config['supported_durations']   ?? [],
            'badge'                 => $config['badge']                 ?? null,
            'badge_class'           => $config['badge_class']           ?? 'bg-slate-500/20 text-slate-400 ring-slate-500/30',
            'icon'                  => $config['icon']                  ?? 'signal',
            'win_rate_estimate'     => $config['win_rate_estimate']     ?? null,
            'signal_frequency'      => $config['signal_frequency']      ?? null,
            'docs_url'              => $config['docs_url']              ?? null,
        ];
    }

    /**
     * Format 'lorenzo_vip' → 'Lorenzo Vip'.
     */
    private function formatIdentifier(string $identifier): string
    {
        return ucwords(str_replace('_', ' ', $identifier));
    }
}
