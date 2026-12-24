<?php

declare(strict_types=1);

namespace App\Module\Map\View;

/**
 * One place in the strip over the map: its id and name, the route that shows it
 * (`map` or `map-plan`), and whether the address names it.
 */
final readonly class PlaceChip
{
    /** @param 'map'|'map-plan' $route */
    public function __construct(
        public int $id,
        public string $name,
        public string $route,
        public bool $current,
    ) {}
}
