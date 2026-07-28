<?php

declare(strict_types=1);

namespace App\Services\Brokers;

use App\Contracts\BrokerInterface;
use App\Exceptions\BrokerConnectionException;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * BrokerManager — Factory and Registry for all broker implementations.
 *
 * This is the ONLY entry point the application uses to obtain a broker instance.
 * Adding a new broker: register it in config/brokers.php — zero core code changes required.
 *
 * Resolves broker instances through the Laravel IoC container,
 * enabling dependency injection in each broker implementation.
 *
 * @package App\Services\Brokers
 */
final class BrokerManager
{
    /**
     * Registry of resolved broker instances (singleton per identifier per request).
     *
     * @var array<string, BrokerInterface>
     */
    private array $resolved = [];

    /**
     * @param  Container  $container  Laravel's IoC container.
     * @param  array<string, class-string<BrokerInterface>>  $brokerMap  Map of identifier => class.
     */
    public function __construct(
        private readonly Container $container,
        private readonly array     $brokerMap,
    ) {}

    // -------------------------------------------------------------------------
    // Resolution
    // -------------------------------------------------------------------------

    /**
     * Resolve and return a broker instance by its identifier.
     *
     * Instances are cached within a single request cycle.
     * A fresh instance is resolved per request (not across requests).
     *
     * @param  string $identifier  e.g., 'pocket_option', 'quotex', 'simulator'
     * @return BrokerInterface
     * @throws InvalidArgumentException  If the identifier is not registered.
     */
    public function broker(string $identifier): BrokerInterface
    {
        if (isset($this->resolved[$identifier])) {
            return $this->resolved[$identifier];
        }

        $class = $this->brokerMap[$identifier]
            ?? throw new InvalidArgumentException(
                "Broker [{$identifier}] is not registered. Available: "
                . implode(', ', array_keys($this->brokerMap))
            );

        if (!class_exists($class)) {
            throw new InvalidArgumentException(
                "Broker class [{$class}] for identifier [{$identifier}] does not exist."
            );
        }

        $instance = $this->container->make($class);

        if (!($instance instanceof BrokerInterface)) {
            throw new InvalidArgumentException(
                "Class [{$class}] must implement " . BrokerInterface::class
            );
        }

        $this->resolved[$identifier] = $instance;

        return $instance;
    }

    /**
     * Resolve the simulator broker (always available regardless of user credentials).
     */
    public function simulator(): BrokerInterface
    {
        return $this->broker('simulator');
    }

    // -------------------------------------------------------------------------
    // Registry Queries
    // -------------------------------------------------------------------------

    /**
     * Return the full list of registered broker identifiers.
     *
     * @return array<int, string>
     */
    public function getRegisteredIdentifiers(): array
    {
        return array_keys($this->brokerMap);
    }

    /**
     * Return all available broker metadata as a Collection.
     * Used by the BrokerController to populate the UI.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getAvailableBrokers(): Collection
    {
        return collect($this->brokerMap)
            ->map(function (string $class, string $identifier): array {
                return $this->buildBrokerMetadata($identifier, $class);
            })
            ->values();
    }

    /**
     * Check whether a given identifier is registered.
     */
    public function has(string $identifier): bool
    {
        return array_key_exists($identifier, $this->brokerMap);
    }

    // -------------------------------------------------------------------------
    // Internal Helpers
    // -------------------------------------------------------------------------

    /**
     * Build the UI-facing metadata array for a single broker.
     * Reads from config/brokers.php for static metadata (name, description, etc.)
     *
     * @param  string                            $identifier
     * @param  class-string<BrokerInterface>     $class
     * @return array<string, mixed>
     */
    private function buildBrokerMetadata(string $identifier, string $class): array
    {
        // Read static metadata from config — never instantiate just for metadata.
        $config = config("brokers.integrations.{$identifier}", []);

        return [
            'identifier'   => $identifier,
            'class'        => $class,
            'display_name' => $config['display_name'] ?? $this->formatIdentifier($identifier),
            'description'  => $config['description']  ?? 'No description available.',
            'type'         => $config['type']          ?? 'api',
            'is_simulated' => $config['is_simulated']  ?? false,
            'is_live'      => $config['is_live']        ?? true,
            'capabilities' => $config['capabilities']  ?? [],
            'logo_path'    => $config['logo_path']     ?? null,
            'status_label' => $config['status_label']  ?? 'Available',
            'docs_url'     => $config['docs_url']      ?? null,
            'requires_credentials' => $config['requires_credentials'] ?? true,
            'min_deposit'  => $config['min_deposit']   ?? null,
            'supported_assets' => $config['supported_assets'] ?? [],
            'badge'        => $config['badge']         ?? null,
        ];
    }

    /**
     * Convert 'pocket_option' → 'Pocket Option'.
     */
    private function formatIdentifier(string $identifier): string
    {
        return ucwords(str_replace('_', ' ', $identifier));
    }

    /**
     * Flush resolved instances (useful in testing).
     */
    public function flush(): void
    {
        $this->resolved = [];
    }
}
