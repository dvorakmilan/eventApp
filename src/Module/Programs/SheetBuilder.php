<?php

declare(strict_types=1);

namespace App\Module\Programs;

use App\Module\Programs\View\Sheet;
use App\Module\Programs\View\SheetFooter;
use App\Program\Programme;
use App\Program\RegistrationWindow;
use App\Program\Section;
use App\Time\Zone;

/**
 * A programme's sheet, the one dialog of the Program screen: its payload (buildDetail(),
 * one per programme id, for every view and the hash deep link) and what its footer offers
 * (footer()). Pure.
 */
final class SheetBuilder
{
    /**
     * The sheet prints the location as given; only the cards and the list rows trim it.
     *
     * @param array<int, Section> $sections
     * @param array<int, string> $pageOfProgram
     * @param array<int, true> $registeredIds
     */
    public static function buildDetail(Programme $program, array $sections, array $pageOfProgram, array $registeredIds): Sheet
    {
        $section = $sections[$program->sectionId] ?? null;

        return new Sheet(
            id: $program->id,
            name: $program->name,
            when: Times::whenLabel($program),
            location: $program->location,
            perex: $program->perex,
            lector: $program->lector,
            tools: $program->tools,
            section: $section?->title,
            sectionDescription: $section?->description,
            page: $pageOfProgram[$program->id] ?? null,
            sectionId: $program->sectionId,
            registered: isset($registeredIds[$program->id]),
            // kissj's isAutoenrolled: fixed for its roles, never in a participant's own list
            preregistered: $program->preregistered,
            images: $program->images,
            placeId: $program->placeId,
            targetSubcamps: $program->targetSubcamps,
        );
    }

    /**
     * The sheet's `Pro` fact for a programme offered to some subcamps only: their names in
     * the programme's order, joined by `, ` with ` a ` before the last, then ` subcamp`
     * (`Oranžový a Zelený subcamp`). A code $names does not name shows as itself. Null for a
     * programme offered to every subcamp.
     *
     * @param list<string> $codes the programme's targetSubcamps
     * @param array<string, string> $names code => name, as getSubcampNames() gives them
     */
    public static function audience(array $codes, array $names): ?string
    {
        if ($codes === []) {
            return null;
        }
        $shown = array_map(static fn(string $code): string => $names[$code] ?? $code, $codes);
        $last = array_pop($shown);

        return ($shown === [] ? $last : implode(', ', $shown) . ' a ' . $last) . ' subcamp';
    }

    /**
     * The programmes the reader has enrolled in that run at the same time as $program, for
     * the sheet that offers `Zapsat`: `Ve stejnou dobu máš zapsáno: Lanové aktivity
     * (9:00–11:00).` Nothing is refused, kissj may well allow both; the reader only learns
     * it before the tap. A programme that ends as the other starts is no clash, and neither
     * is one nobody enrols in (`preregistered`, a whole camp's day among them), nor one
     * without both its dates. Null for none.
     *
     * @param list<Programme> $mine
     */
    public static function clash(Programme $program, array $mine): ?string
    {
        if ($program->start === null || $program->end === null) {
            return null;
        }
        $names = [];
        foreach ($mine as $other) {
            if ($other->id !== $program->id
                && $other->preregistered === false
                && $other->start !== null
                && $other->end !== null
                && $other->start < $program->end
                && $other->end > $program->start
            ) {
                $names[] = $other->name . ' (' . Times::timeRange($other) . ')';
            }
        }

        return $names === [] ? null : 'Ve stejnou dobu máš zapsáno: ' . implode(', ', $names) . '.';
    }

    /**
     * What a sheet's footer offers, in the order the spec's bullets imply: not paired
     * first; then a window that is not open, by why; then, paired and open, a line for a
     * preregistered programme, which nobody enrols in, else register or unregister. Null when the participant's
     * own list could not be read: "register" would be a guess.
     *
     * Only the sheet's `preregistered` and `registered` are read.
     */
    public static function footer(Sheet $detail, bool $paired, bool $mineRead, RegistrationWindow $window, \DateTimeImmutable $now): ?SheetFooter
    {
        if (!$paired) {
            return new SheetFooter('unpaired', null);
        }
        $state = $window->state($now);
        if ($state === 'before' && $window->start !== null) {
            $start = $window->start->setTimezone(Zone::prague());

            return new SheetFooter('before', 'Přihlašování začne ' . $start->format('j. n. Y \\v ' . Times::CLOCK));
        }
        if ($state === 'after') {
            return new SheetFooter('after', 'Přihlašování skončilo');
        }
        if ($state !== 'open') {
            return new SheetFooter('none', 'Přihlašování zatím není otevřené');
        }
        if ($detail->preregistered) {
            return new SheetFooter('fixed', 'Na tenhle program se nezapisuje.');
        }
        if (!$mineRead) {
            return null;
        }

        return new SheetFooter($detail->registered ? 'unregister' : 'register', null);
    }
}
