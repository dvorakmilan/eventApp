<?php

declare(strict_types=1);

namespace App\Module\Home\View;

/**
 * One step of Domů's timeline before the start that the reader's registration goes through:
 * `login`, `payment`, `sfh` or `programs`. `done` is null when the source does not say, or nobody is
 * logged in to ask about; `current` marks the first step known to be missing.
 */
final readonly class HomeStep
{
    public function __construct(
        public string $key,
        public ?bool $done,
        public bool $current,
    ) {}
}
