<?php

declare(strict_types=1);

namespace App\Module\Home;

use App\Module\Home\View\Countdown;
use App\Module\Home\View\Step;
use App\Module\Home\View\WindowCard;
use App\Program\Participant;

/**
 * Domů's `Co tě čeká` as the steps of a registration in the order they come: the
 * registration and login, the fee, Safe from Harm, the choice of programmes (while its
 * window is ahead or open), the phone, and the event itself. A step is ticked only on what
 * is known: when kissj does not say whether the fee is paid, the line sends the reader to
 * KissJ rather than guessing.
 */
final class HomeSteps
{
    /** The roles whose fee is their patrol's (kissj's codes). */
    private const array PATROL = ['pl', 'pp'];

    /**
     * @param bool $paired whether the reader is logged in
     * @param Participant|null $participant null when logged out, and when the provider failed
     * @return list<Step>
     */
    public static function build(bool $paired, ?Participant $participant, ?WindowCard $window, ?Countdown $countdown): array
    {
        $patrol = in_array($participant?->role, self::PATROL, true);
        $steps = [
            $paired
                ? ['login', 'done', 'Registrace a přihlášení', $participant?->nickname !== null ? 'Přihlášení: ' . $participant->nickname : 'Hotovo']
                : ['login', 'todo', 'Zaregistruj se a přihlas', 'Registrace na akci je v KissJ. Pak se přihlas i tady.'],
            match ($participant?->paid) {
                true => ['fee', 'done', $patrol ? 'Patrola má zaplaceno' : 'Zaplaceno', 'Platba dorazila.'],
                false => ['fee', 'todo', $patrol ? 'Patrola zatím nemá zaplaceno' : 'Zaplať účastnický poplatek', 'Platební údaje najdeš v KissJ.'],
                null => ['fee', 'open', 'Zaplacení', $paired ? 'Jestli máš zaplaceno, zjistíš v KissJ.' : 'Jestli máš zaplaceno, uvidíš po přihlášení.'],
            },
            match ($participant?->safeFromHarm) {
                true => ['sfh', 'done', 'Safe from Harm', 'Dotazník máš vyplněný.'],
                false => ['sfh', 'todo', 'Vyplň dotazník Safe from Harm', 'Najdeš ho v KissJ.'],
                null => ['sfh', 'open', 'Dotazník Safe from Harm', $paired ? 'Jestli ho máš vyplněný, zjistíš v KissJ.' : 'Vyplníš ho v KissJ.'],
            },
        ];
        if ($window?->state === 'before') {
            $steps[] = ['programmes', 'open', 'Přihlašování na programy', $window->label];
        } elseif ($window?->state === 'open') {
            $steps[] = $participant !== null && $participant->programmes !== []
                ? ['programmes', 'done', 'Programy máš vybrané', 'Změnit je můžeš ' . mb_lcfirst($window->label) . '.']
                : ['programmes', $paired ? 'todo' : 'open', 'Vyber si programy', $window->label];
        }
        $steps[] = ['phone', 'open', 'Ať ti nic neuteče', 'Měj aplikaci po ruce a nech si posílat změny programu.'];
        if ($countdown !== null) {
            // the template writes the heading, whose days the device clock redraws
            $steps[] = ['event', 'open', '', $countdown->range];
        }

        $current = array_find_key($steps, static fn(array $step): bool => $step[1] === 'todo');

        return array_map(
            static fn(int $i, array $step): Step => new Step($step[0], $step[1], $step[2], $step[3], $i === $current),
            array_keys($steps),
            $steps,
        );
    }
}
