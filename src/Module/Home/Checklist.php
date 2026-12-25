<?php

declare(strict_types=1);

namespace App\Module\Home;

use App\EventConfig;
use App\Module\Home\View\Step;
use App\Module\Home\View\WindowCard;
use App\Program\Participant;

/**
 * What awaits the reader before the event, in the order of the registration: signing in,
 * the payment, the Safe from Harm questionnaire, the programmes, the phone, the event.
 * The payment and the questionnaire are there only for an event whose config lists them
 * (`checklist`), and are done or missing only when the source says so: a kissj that sends
 * neither leaves them unknown, and the step then points to KissJ. The order is the usual
 * one, not a condition: every step can be done on its own.
 */
final class Checklist
{
    /**
     * @param Participant|null $participant null when logged out, or when the source failed
     * @return list<Step>
     */
    public static function steps(EventConfig $event, bool $paired, ?Participant $participant, ?WindowCard $window): array
    {
        $states = ['login' => $paired ? 'done' : 'todo'];
        if (in_array('payment', $event->checklist, true)) {
            $states['payment'] = self::state($participant?->paid);
        }
        if (in_array('safeFromHarm', $event->checklist, true)) {
            $states['safeFromHarm'] = self::state($participant?->safeFromHarm);
        }
        if ($event->isEnabled('programs')) {
            $chosen = $participant !== null && $participant->programmes !== [];
            // nothing chosen is only missing while it can be chosen
            $states['programs'] = $chosen ? 'done' : ($participant !== null && $window?->state === 'open' ? 'todo' : 'unknown');
        }
        // the phone's own scripts know what is set up on it, the server does not
        $states['phone'] = 'unknown';
        $states['event'] = 'unknown';

        $steps = [];
        foreach ($states as $key => $state) {
            $steps[] = new Step($key, $state);
        }

        return $steps;
    }

    private static function state(?bool $done): string
    {
        return match ($done) {
            true => 'done',
            false => 'todo',
            null => 'unknown',
        };
    }
}
