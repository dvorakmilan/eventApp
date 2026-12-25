<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\EventConfig;
use App\Module\Home\Checklist;
use App\Module\Home\View\Step;
use App\Module\Home\View\WindowCard;
use App\Program\Participant;
use PHPUnit\Framework\TestCase;

final class ChecklistTest extends TestCase
{
    /** @return array<string, string> key => state, the current step's with a star */
    private static function states(string $slug, bool $paired, ?Participant $participant, ?WindowCard $window = null): array
    {
        $event = EventConfig::load(dirname(__DIR__, 2) . '/events', $slug);

        return array_column(array_map(
            static fn(Step $step): array => [$step->key, $step->state . ($step->current ? '*' : '')],
            Checklist::steps($event, $paired, $participant, $window),
        ), 1, 0);
    }

    public function testAnEventWithoutTheKeyHasNeitherThePaymentNorTheQuestionnaire(): void
    {
        self::assertSame(['login' => 'todo*', 'phone' => 'unknown', 'event' => 'unknown'], self::states('obrok27', false, null));
    }

    public function testWhatTheSourceDoesNotSayIsUnknownAndNeverCurrent(): void
    {
        $steps = self::states('sablona27', true, new Participant(1, null, []), new WindowCard('open', 'Do 1. 1. 2099'));

        self::assertSame(['login' => 'done', 'payment' => 'unknown', 'safeFromHarm' => 'unknown', 'programs' => 'todo*', 'phone' => 'unknown', 'event' => 'unknown'], $steps);
    }

    public function testTheFirstMissingStepIsTheCurrentOne(): void
    {
        $steps = self::states('sablona27', true, new Participant(1, null, [], paid: false, safeFromHarm: false), new WindowCard('before', '1. 1. 2099 · 18:00'));

        self::assertSame(['login' => 'done', 'payment' => 'todo*', 'safeFromHarm' => 'todo', 'programs' => 'unknown', 'phone' => 'unknown', 'event' => 'unknown'], $steps);
    }

    public function testAnOutageLeavesAPairedReaderWithoutAnyClaim(): void
    {
        $steps = self::states('sablona27', true, null, new WindowCard('open', 'Do 1. 1. 2099'));

        self::assertSame(['done', 'unknown', 'unknown', 'unknown', 'unknown', 'unknown'], array_values($steps));
    }
}
