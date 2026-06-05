<?php

declare(strict_types=1);

namespace Acme\Engine\ModuleRuntime;

use RuntimeException;

final class Manifest
{
    public function __construct(
        public readonly string $name,
        public readonly string $version,
        public readonly string $title,
        public readonly string $engine,
        public readonly string $provider,
        /** @var array<string,string> */
        public readonly array $dependencies,
        /** @var list<string> */
        public readonly array $provides,
        public readonly string $path,
        public readonly ?string $migrationsPath = null,
    ) {}

    public static function fromPath(string $modulePath): self
    {
        $manifestFile = $modulePath.'/module.json';
        if (! is_file($manifestFile)) {
            throw new RuntimeException("module.json not found at {$manifestFile}");
        }
        $raw = json_decode((string) file_get_contents($manifestFile), true, flags: JSON_THROW_ON_ERROR);

        $migrations = $modulePath.'/database/migrations';

        return new self(
            name: $raw['name'],
            version: $raw['version'],
            title: $raw['title'] ?? $raw['name'],
            engine: $raw['engine'],
            provider: $raw['provider'],
            dependencies: $raw['dependencies'] ?? [],
            provides: $raw['provides'] ?? [],
            path: $modulePath,
            migrationsPath: is_dir($migrations) ? $migrations : null,
        );
    }
}
