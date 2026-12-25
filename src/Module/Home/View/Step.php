<?php

declare(strict_types=1);

namespace App\Module\Home\View;

/**
 * One step of Domů's checklist before the start (Checklist::steps()); its words are in
 * templates/homepage.twig, picked by `key`. `state` is `done`, `todo` (known to be missing)
 * or `unknown` (nobody told the app, or it is not the reader's turn yet), a string, because
 * the template compares it with one. `current` marks the first missing step, at most one.
 */
final readonly class Step
{
    /** @param 'login'|'payment'|'safeFromHarm'|'programs'|'phone'|'event' $key */
    public function __construct(
        public string $key,
        public string $state,
        public bool $current = false,
    ) {}
}
