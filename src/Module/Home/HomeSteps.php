<?php

declare(strict_types=1);

namespace App\Module\Home;

use App\Module\Home\View\Countdown;
use App\Module\Home\View\Step;
use App\Module\Home\View\WindowCard;
use App\Program\Participant;

/**
 * Domů's `Co tě čeká` as the tasks of a registration on one timeline: the registration and
 * login, the fee, Safe from Harm, the choice of programmes, the phone, and the event itself.
 * They can be done in any order, so none is marked as the next one. A step is ticked only on
 * what is known: when kissj does not say whether the fee is paid, the line sends the reader
 * to KissJ rather than guessing.
 */
final class HomeSteps
{
    /** The roles whose fee is their patrol's (kissj's codes). */
    private const array PATROL = ['pl', 'pp'];

    /**
     * @param bool $paired whether the reader is logged in
     * @param Participant|null $participant null when logged out, and when the provider failed
     * @param bool $programs whether the event has the Program screen
     * @return list<Step>
     */
    public static function build(bool $paired, ?Participant $participant, bool $programs, ?WindowCard $window, ?Countdown $countdown): array
    {
        $patrol = in_array($participant?->role, self::PATROL, true);
        $name = $participant?->nickname;
        $steps = [
            $paired
                ? new Step('login', 'done', 'Registrace a přihlášení', $name !== null ? 'Hotovo, jsi tu jako ' . $name . '.' : 'Hotovo, jsi tu pod svou registrací.')
                : new Step('login', 'todo', 'Registrace a přihlášení', 'Zaregistruj se v KissJ a pak se přihlas i tady.'),
            match ($participant?->paid) {
                true => new Step('fee', 'done', 'Zaplacení', $patrol ? 'Tvoje patrola zaplatila.' : 'Máš zaplaceno.'),
                false => new Step('fee', 'todo', 'Zaplacení', $patrol ? 'Tvoje patrola ještě nezaplatila.' : 'Ještě nemáš zaplaceno.'),
                null => new Step('fee', 'open', 'Zaplacení', $paired ? 'Jestli máš zaplaceno, zjistíš v KissJ.' : 'Jestli máš zaplaceno, uvidíš po přihlášení.'),
            },
            match ($participant?->safeFromHarm) {
                true => new Step('sfh', 'done', 'Dotazník Safe from Harm', 'Dotazník máš vyplněný.'),
                false => new Step('sfh', 'todo', 'Dotazník Safe from Harm', 'Dotazník ještě nemáš vyplněný.'),
                null => new Step('sfh', 'open', 'Dotazník Safe from Harm', $paired ? 'Jestli ho máš vyplněný, zjistíš v KissJ.' : 'Vyplníš ho v KissJ.'),
            },
        ];
        if ($programs) {
            $steps[] = self::programmes($paired, count($participant->programmes ?? []), $window);
        }
        $steps[] = new Step('phone', 'open', 'Aplikace v telefonu', 'Ulož si ji na plochu a zapni notifikace, ať ti nic neuteče.');
        if ($countdown !== null) {
            $steps[] = new Step('event', 'open', 'Potkáme se na akci', $countdown->range);
        }

        return $steps;
    }

    private static function programmes(bool $paired, int $chosen, ?WindowCard $window): Step
    {
        $title = 'Výběr programů';
        $open = $window?->state === 'open';
        // WindowCard's label: "Do 15. 4. 2097" while the window is open
        $until = $open ? mb_lcfirst($window->label) : '';
        if ($chosen > 0) {
            return new Step('programmes', 'done', $title, 'Vybráno: ' . $chosen . '.' . ($open ? ' Změnit výběr můžeš ' . $until . '.' : ''), $open);
        }
        if ($open) {
            return new Step('programmes', $paired ? 'todo' : 'open', $title, 'Vybírat můžeš ' . $until . '.');
        }

        return new Step('programmes', 'open', $title, $window !== null ? 'Přihlašování začne ' . $window->label . '.' : 'Programy si zatím můžeš prohlédnout.');
    }
}
