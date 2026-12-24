<?php

declare(strict_types=1);

namespace Tests\Browser;

use PHPUnit\Framework\Attributes\Group;

/** Přehled's search field and section chips (www/js/programs/find.js). */
#[Group('browser')]
final class ProgramSearchTest extends BrowserTestCase
{
    private const string ROWS = 'return Array.from(document.querySelectorAll(".view-overview .pl-item")).filter(row => row.getClientRects().length > 0).map(row => row.querySelector(".pl-name").textContent.trim());';

    private static function type(string $text): void
    {
        self::script('const field = document.querySelector("[data-pg-query]"); field.value = arguments[0]; field.dispatchEvent(new Event("input", {bubbles: true}));', [$text]);
    }

    public function testTheSearchNarrowsTheRowsAndIsClearedAgain(): void
    {
        self::visit('/korbo26/programy/prehled');
        self::waitFor('return document.querySelector(".pg").dataset.pgReady === "1";');
        $all = self::script(self::ROWS);

        self::type('VOLEJ');
        $found = self::script(self::ROWS);
        self::assertContains('Volejbal', $found);
        self::assertLessThan(count($all), count($found));
        self::assertStringStartsWith(count($found) . ' program', self::script('return document.querySelector("[data-pg-found]").textContent;'));

        self::type('xyzzy');
        self::assertSame([], self::script(self::ROWS));
        self::tap('[data-pg-find-reset]');
        self::assertSame($all, self::script(self::ROWS));
    }

    public function testASectionChipShowsItsOwnRowsAndSurvivesAMorph(): void
    {
        self::visit('/korbo26/programy/prehled');
        self::waitFor('return document.querySelector(".pg").dataset.pgReady === "1";');
        $all = self::script(self::ROWS);
        $sections = 'return Array.from(new Set(Array.from(document.querySelectorAll(".view-overview .pl-item")).filter(row => row.getClientRects().length > 0).map(row => row.dataset.section)));';

        self::tap('.section-chip');
        self::assertSame([self::script('return document.querySelector(".section-chip").dataset.pgSection;')], self::script($sections));
        $found = self::script(self::ROWS);
        self::script('return import(document.querySelector(\'script[type="module"][src*="/loader/"], script[type="module"]\').src).then(() => { document.querySelector("[data-screen]").dispatchEvent(new CustomEvent("screen:morphed", {bubbles: true})); });');
        self::assertSame($found, self::script(self::ROWS));
        self::tap('.section-chip');
        self::assertSame($all, self::script(self::ROWS));
    }
}
