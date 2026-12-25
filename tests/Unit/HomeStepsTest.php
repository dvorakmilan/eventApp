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
    public function testLoggedOutNothingIsTicked(): void
    {
        $steps = $this->steps(false, null);

        self::assertSame(['login', 'fee', 'sfh', 'programmes', 'phone'], array_keys($steps));
        self::assertSame('todo', $steps['login']->state);
        self::assertNotContains('done', array_column($steps, 'state'));
        self::assertSame('Jestli máš zaplaceno, uvidíš po přihlášení.', $steps['fee']->line);
    }

    /** kissj says neither, or the provider failed: the reader is sent there, nothing is guessed. */
    public function testWhatKissjDoesNotSayStaysOpen(): void
    {
        foreach ([null, new Participant(1, 'Jana', [])] as $participant) {
            $steps = $this->steps(true, $participant);
            self::assertSame(['done', 'open', 'open', 'open', 'open'], array_values(array_column($steps, 'state')));
            self::assertStringContainsString('zjistíš v KissJ', $steps['fee']->line);
        }
    }

    /** The title names the task in every state; the line tells whose fee it is and how far. */
    public function testThePaidFeeIsTheReadersOrTheirPatrols(): void
    {
        foreach ([['ist', true, 'done', 'Máš zaplaceno.'], ['pl', true, 'done', 'Tvoje patrola zaplatila.'], ['pp', false, 'todo', 'Tvoje patrola ještě nezaplatila.']] as [$role, $paid, $state, $line]) {
            $fee = $this->steps(true, new Participant(1, null, [], $role, null, $paid))['fee'];
            self::assertSame(['Zaplacení', $state, $line], [$fee->title, $fee->state, $fee->line]);
        }
    }

    public function testTheProgrammesFollowTheirWindow(): void
    {
        $open = new WindowCard('open', 'Do 1. 1. 2099');
        $before = new WindowCard('before', '1. 1. 2098 · 18:00');
        $programme = Programme::fromArray(['id' => 7, 'name' => 'Lanové centrum']) ?? self::fail('a programme');
        $chose = new Participant(1, null, [$programme]);
        $none = new Participant(1, null, []);

        foreach ([
            [$none, $before, 'open', 'Přihlašování začne 1. 1. 2098 · 18:00.', false],
            [$none, $open, 'todo', 'Vybírat můžeš do 1. 1. 2099.', false],
            [$none, null, 'open', 'Programy si zatím můžeš prohlédnout.', false],
            [$chose, $open, 'done', 'Vybráno: 1. Změnit výběr můžeš do 1. 1. 2099.', true],
            [$chose, null, 'done', 'Vybráno: 1.', false],
        ] as [$participant, $window, $state, $line, $changeable]) {
            $step = $this->steps(true, $participant, $window)['programmes'];
            self::assertSame(['Výběr programů', $state, $line, $changeable], [$step->title, $step->state, $step->line, $step->changeable]);
        }
        self::assertNotContains('programmes', array_column(HomeSteps::build(true, $none, false, $open, null), 'key'));
    }

    /** @return array<string, Step> */
    private function steps(bool $paired, ?Participant $participant, ?WindowCard $window = null): array
    {
        return array_column(HomeSteps::build($paired, $participant, true, $window, null), null, 'key');
    }
}
