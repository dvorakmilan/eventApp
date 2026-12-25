<?php

declare(strict_types=1);

namespace App\Module\Home\View;

use App\Program\Participant;
use App\Push\Notification;

/**
 * Domů's view model (HomeModel::build()). `phase` is where the event is on the Prague
 * calendar — `before`, `during` or `after`, null for an event without dates (rendered as
 * during); `range` is the event's dates as one line, only before the start, the window card only while the
 * registration window is ahead or open, and `nextUp` only when the participant has a
 * programme to show. `news` is today's notifications, `steps` the checklist before the start
 * (`[]` from it on) and `participant` the reader it speaks to, null when not known.
 */
final readonly class HomeView
{
    /**
     * @param list<Notification> $news
     * @param list<Step> $steps
     */
    public function __construct(
        public ?string $phase,
        public string $todayLabel,
        public ?string $range,
        public ?WindowCard $window,
        public bool $paired,
        public array $news,
        public ?NextUpView $nextUp,
        public array $steps,
        public ?Participant $participant,
    ) {}
}
