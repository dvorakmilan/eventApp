<?php

declare(strict_types=1);

namespace App\Module\Home\View;

/**
 * One step of Domů's checklist (HomeSteps): `key` names it for the template, which adds its
 * action. `state` is `done`, `todo`, or `open` for one the server cannot tick: kissj does not
 * say, or it is settled on the phone or by the calendar. The title names the task whatever its
 * state, and the line under it says how far it is. `changeable` is a done step's: whether the
 * reader can still change it.
 */
final readonly class Step
{
    public function __construct(
        public string $key,
        public string $state,
        public string $title,
        public string $line,
        public bool $changeable = false,
    ) {}
}
