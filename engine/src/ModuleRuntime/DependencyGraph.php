<?php

declare(strict_types=1);

namespace Acme\Engine\ModuleRuntime;

use Composer\Semver\Semver;
use RuntimeException;

final class DependencyGraph
{
    /**
     * @param  array<string, Manifest>  $manifests  keyed by module name
     * @return list<Manifest>  topologically sorted (dependencies first)
     */
    public static function topologicalSort(array $manifests): array
    {
        // Validate dependency ranges
        foreach ($manifests as $m) {
            foreach ($m->dependencies as $dep => $range) {
                if (! isset($manifests[$dep])) {
                    throw new RuntimeException("Module [{$m->name}] depends on [{$dep}] which is not enabled.");
                }
                if (! Semver::satisfies($manifests[$dep]->version, $range)) {
                    throw new RuntimeException(
                        "Module [{$m->name}] requires {$dep} {$range} but enabled version is {$manifests[$dep]->version}."
                    );
                }
            }
        }

        $sorted = [];
        $visited = [];
        $visiting = [];

        $visit = function (Manifest $m) use (&$visit, &$sorted, &$visited, &$visiting, $manifests) {
            if (isset($visited[$m->name])) {
                return;
            }
            if (isset($visiting[$m->name])) {
                throw new RuntimeException("Cyclic dependency detected involving [{$m->name}].");
            }
            $visiting[$m->name] = true;
            foreach (array_keys($m->dependencies) as $dep) {
                $visit($manifests[$dep]);
            }
            unset($visiting[$m->name]);
            $visited[$m->name] = true;
            $sorted[] = $m;
        };

        foreach ($manifests as $m) {
            $visit($m);
        }

        return $sorted;
    }
}
