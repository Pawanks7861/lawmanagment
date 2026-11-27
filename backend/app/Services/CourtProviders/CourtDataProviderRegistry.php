<?php

namespace App\Services\CourtProviders;

use InvalidArgumentException;

class CourtDataProviderRegistry
{
    /** @var array<string, CourtDataProviderInterface> */
    private array $providers = [];

    public function __construct(
        ManualCourtDataProvider $manual,
        FileImportCourtDataProvider $fileImport,
        MockCourtDataProvider $mock,
        AuthorizedExternalCourtDataProvider $authorizedExternal,
    ) {
        foreach ([$manual, $fileImport, $mock, $authorizedExternal] as $provider) {
            $this->providers[$provider->key()] = $provider;
        }
    }

    public function get(string $key): CourtDataProviderInterface
    {
        if (! isset($this->providers[$key])) {
            throw new InvalidArgumentException("Unknown court data provider [{$key}].");
        }

        return $this->providers[$key];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function catalog(): array
    {
        return array_values(array_map(
            fn (CourtDataProviderInterface $p) => $p->getProviderCapabilities(),
            $this->providers
        ));
    }

    public function has(string $key): bool
    {
        return isset($this->providers[$key]);
    }
}
