<?php

declare(strict_types=1);

namespace Acme\Engine\ModuleRuntime;

use Acme\Engine\Engine;
use Composer\Semver\Semver;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Discovers, validates, sorts, and boots modules.
 *
 * Reads modules.enabled.json (the prototype's "client manifest") and:
 *   1. loads each module's module.json from modules/<name>/
 *   2. validates engine compatibility range
 *   3. topologically sorts by dependencies
 *   4. registers their service providers in order
 */
final class ModuleRuntime
{
    /** @var list<Manifest> */
    private array $loaded = [];

    public function __construct(
        private readonly Application $app,
        private readonly string $modulesRoot,
        private readonly string $enabledManifestPath,
        private readonly bool $strict = true,
    ) {}

    /**
     * Discover + validate + register. Returns the loaded manifest list.
     *
     * @return list<Manifest>
     */
    public function boot(): array
    {
        if (! is_file($this->enabledManifestPath)) {
            Log::info('[engine] no modules.enabled.json found; running engine-only.', [
                'engine' => Engine::VERSION,
            ]);

            return [];
        }

        $config = json_decode((string) file_get_contents($this->enabledManifestPath), true);
        $enabled = $config['modules'] ?? [];

        /** @var array<string,Manifest> $manifests */
        $manifests = [];
        foreach ($enabled as $name) {
            $path = rtrim($this->modulesRoot, '/').'/'.$name;
            if (! is_dir($path)) {
                $this->fail("Enabled module [{$name}] not found at {$path}");

                continue;
            }
            try {
                $manifest = Manifest::fromPath($path);
            } catch (Throwable $e) {
                $this->fail("Failed to load module [{$name}]: {$e->getMessage()}");

                continue;
            }

            // 1. compatibility check
            if (! Semver::satisfies(Engine::VERSION, $manifest->engine)) {
                $exc = new IncompatibleModuleException($manifest->name, $manifest->engine, Engine::VERSION);
                $this->fail($exc->getMessage());

                continue;
            }

            $manifests[$manifest->name] = $manifest;
        }

        // 2. dependency resolution + topological sort
        try {
            $ordered = DependencyGraph::topologicalSort($manifests);
        } catch (Throwable $e) {
            $this->fail("Module dependency resolution failed: {$e->getMessage()}");

            return [];
        }

        // 3. register providers in order
        foreach ($ordered as $m) {
            try {
                $this->app->register($m->provider);
                if ($m->migrationsPath !== null) {
                    /** @var \Illuminate\Database\Migrations\Migrator $migrator */
                    $this->app->afterResolving('migrator', function ($migrator) use ($m): void {
                        $migrator->path($m->migrationsPath);
                    });
                    // Ensure path is also picked up for already-resolved migrator
                    if ($this->app->resolved('migrator')) {
                        $this->app->make('migrator')->path($m->migrationsPath);
                    }
                }
            } catch (Throwable $e) {
                $this->fail("Failed to boot module [{$m->name}]: {$e->getMessage()}");

                continue;
            }
        }

        $this->loaded = $ordered;

        Log::info('[engine] boot complete', [
            'engine' => Engine::VERSION,
            'modules' => array_map(fn (Manifest $m) => "{$m->name}@{$m->version}", $ordered),
        ]);

        return $ordered;
    }

    /** @return list<Manifest> */
    public function loaded(): array
    {
        return $this->loaded;
    }

    private function fail(string $message): void
    {
        if ($this->strict) {
            Log::error('[engine] '.$message);
            throw new \RuntimeException($message);
        }
        Log::warning('[engine] '.$message.' (graceful mode: skipped)');
    }
}
