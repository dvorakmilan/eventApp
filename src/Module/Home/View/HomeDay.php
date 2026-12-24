<?php

declare(strict_types=1);

namespace App\Module\Home\View;

/**
 * One day of the event in Domů's strip: its date (`Y-m-d`), the short weekday and the date as
 * read (`pá`, `11. 6.`), the full weekday for its accessible name, and where today stands to it.
 * www/js/home/countdown.js draws `past` and `today` again from the device clock.
 */
final readonly class HomeDay
{
    public function __construct(
        public string $date,
        public string $weekday,
        public string $label,
        public string $name,
        public bool $past,
        public bool $today,
    ) {}
}
