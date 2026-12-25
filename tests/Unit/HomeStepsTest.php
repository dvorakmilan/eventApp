<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Module\Home\HomeSteps;
use App\Module\Home\View\Step;
use App\Module\Home\View\WindowCard;
use App\Program\Participant;
use App\Program\Programme;
use PHPUnit\Framework\TestCase;

/** Domů's checklist: a step is ticked only on what kissj says. */
final class HomeStepsTest extends TestCase
{
    public function testLoggedOutTheLoginIsNextAndNothingIsTicked(): void
    {
        $steps = $this->steps(false, null);

        self::assertSame(['login', 'fee', 'sfh', 'phone'], array_keys($steps));
        self::assertTrue($steps['login']->current);
        self::assertNotContains('done', array_column($steps, 'state'));
        self::assertSame('Jestli máš zaplaceno, uvidíš po přihlášení.', $steps['fee']->line);
    }

    /** kissj says neither, or the provider failed: the reader is sent there, nothing is guessed. */
    public function testWhatKissjDoesNotSayStaysOpen(): void
    {
        foreach ([null, new Participant(1, 'Jana', [])] as $participant) {
            $steps = $this->steps(true, $participant);
            self::assertSame(['done', 'open', 'open', 'open'], array_values(array_column($steps, 'state')));
            self::assertStringContainsString('zjistíš v KissJ', $steps['fee']->line);
            self::assertNotContains(true, array_column($steps, 'current'));
        }
    }

    public function testThePaidFeeIsTheReadersOrTheirPatrols(): void
    {
        self::assertSame('Zaplaceno', $this->steps(true, new Participant(1, null, [], 'ist', null, true))['fee']->title);
        foreach (['pl', 'pp'] as $role) {
            $fee = $this->steps(true, new Participant(1, null, [], $role, null, true))['fee'];
            self::assertSame(['done', 'Patrola má zaplaceno'], [$fee->state, $fee->title]);
        }
        $owed = $this->steps(true, new Participant(1, null, [], null, null, false, false));
        self::assertTrue($owed['fee']->current);
        self::assertFalse($owed['sfh']->current, 'one step is next');
    }

    public function testTheProgrammesFollowTheirWindow(): void
    {
        $open = new WindowCard('open', 'Do 1. 1. 2099');
        self::assertSame('open', $this->steps(true, null, new WindowCard('before', '1. 1. 2098 · 18:00'))['programmes']->state);
        self::assertSame('todo', $this->steps(true, new Participant(1, null, []), $open)['programmes']->state);
        $programme = Programme::fromArray(['id' => 7, 'name' => 'Lanové centrum']) ?? self::fail('a programme');
        self::assertSame('done', $this->steps(true, new Participant(1, null, [$programme]), $open)['programmes']->state);
    }

    /** @return array<string, Step> */
    private function steps(bool $paired, ?Participant $participant, ?WindowCard $window = null): array
    {
        return array_column(HomeSteps::build($paired, $participant, $window, null), null, 'key');
    }
}
