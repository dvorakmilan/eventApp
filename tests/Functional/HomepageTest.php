<?php

declare(strict_types=1);

namespace Tests\Functional;

use App\Program\LocalProgramProvider;
use App\Program\Participant;
use App\Program\ProgramProviderInterface;
use App\Program\Programme;
use App\Push\MessageRepository;
use DateTimeImmutable;
use LogicException;
use Psr\Clock\ClockInterface;
use Tests\CoreStylesheet;
use Tests\FixedClock;

/**
 * Domů. Which half of it a reader sees follows the event's dates, so every assertion that
 * depends on the phase runs on a fixture event whose dates never move: window-before and
 * window-open (2098, so always "before"), listed-past (2025) and korbo26 (2026, over for good).
 */
final class HomepageTest extends AppTestCase
{
    private const string PAIR_CARD = '<section class="link-card is-highlight pair-card" data-key="pair">';

    private function fixture(string $slug, array $overrides = []): \Slim\App
    {
        return $this->createApp($slug, $overrides, fixtureEvent: true);
    }

    public function testHomepageRenders(): void
    {
        $response = $this->request($this->createApp(), 'GET', '/');

        self::assertSame(200, $response->getStatusCode());
        $html = (string) $response->getBody();
        self::assertStringContainsString('Obrok 2019', $html);
        self::assertStringContainsString('Krizový telefon', $html);
    }

    public function testAnEventWithoutAFooterLinkRendersNoEmptyLink(): void
    {
        $html = (string) $this->request($this->createApp('korbo26'), 'GET', '/')->getBody();
        self::assertStringNotContainsString('<a href=""></a>', $html);
    }

    public function testTheAppBarHomeLinkIsNamedForTheEvent(): void
    {
        $app = $this->createApp('korbo26');
        $name = \App\EventConfig::load($this->eventsDir(), 'korbo26')->name;
        self::assertStringContainsString('<span class="sr-only">' . htmlspecialchars($name) . ' – úvod</span>', (string) $this->request($app, 'GET', '/informace')->getBody());
    }

    public function testLongUrlsWrapInsteadOfBeingClipped(): void
    {
        $css = CoreStylesheet::read();
        foreach (['.news-body', '.sheet-perex', '.pl-perex'] as $selector) {
            self::assertMatchesRegularExpression('/' . preg_quote($selector, '/') . '\s*\{[^}]*overflow-wrap:\s*anywhere/', $css, $selector);
        }
    }

    /** The crisis contact moved to Informace (InfoModuleTest); Domů carries none. */
    public function testTheEmergencyBoxIsNotOnTheHomeScreen(): void
    {
        $html = (string) $this->request($this->createApp('obrok27'), 'GET', '/')->getBody();

        self::assertStringNotContainsString('class="emergency', $html);
        self::assertStringNotContainsString('tel:', $html);
    }

    // --- before the start ------------------------------------------------------

    public function testBeforeTheStartTheCountdownAndTheWindowsStartShow(): void
    {
        $html = (string) $this->request($this->fixture('window-before'), 'GET', '/')->getBody();

        // the timeline: what is coming, up to the event itself
        self::assertMatchesRegularExpression('#<h2 class="hero-title">Co tě čeká</h2>\s*<ol class="steps">#u', $html);
        self::assertSame(['login', 'programs', 'reminders', 'meet'], self::steps($html), 'an event that names no registration step has only the app\'s own');
        self::assertStringContainsString('<p>Výběr se otevře 15. 3. 2097 v 18:00.</p>', $html);
        self::assertMatchesRegularExpression('#<li class="step" data-key="step-meet" data-countdown data-start="2098-06-02">\s*<h3>Potkáme se na akci</h3>\s*<p>Už za <span data-countdown-days>\d+</span> <span data-countdown-unit>(den|dny|dní)</span>, 2\.–5\. 6\. 2098</p>\s*</li>#u', $html);
        self::assertStringNotContainsString('home-date', $html);
        self::assertStringNotContainsString('Starší notifikace', $html);
        self::assertStringNotContainsString('data-next-up', $html);
    }

    public function testWhileTheWindowIsOpenALoggedOutReaderIsToldWhereToLook(): void
    {
        $html = (string) $this->request($this->fixture('window-open'), 'GET', '/')->getBody();

        self::assertStringContainsString('<p>Vybírat můžeš do 15. 4. 2097, jen se nejdřív přihlas. Prohlédnout si je můžeš už teď v sekci Program.</p>', $html);
        self::assertStringNotContainsString('Vybrat programy', $html);
    }

    /** Nothing chosen: the step is the current one, with the way to choose. */
    public function testWhileTheWindowIsOpenAPairedReaderGetsTheButton(): void
    {
        $app = $this->beforeSablona([true, true, true, 'ist'], []);
        $this->pair($app);
        $html = (string) $this->request($app, 'GET', '/')->getBody();

        self::assertMatchesRegularExpression('#data-key="step-programs" aria-current="step">\s*<h3>Vyber si programy</h3>\s*<p>Vybírat můžeš do 1\. 1\. 2099\.</p>\s*<p class="step-actions"><a class="btn" href="/sablona27/programy/prehled">Vybrat programy</a></p>#u', $html);
        // before the start there is no programme of the day to show
        self::assertStringNotContainsString('data-next-up', $html);
    }

    /** Something chosen: the step is done and says how many, and the choice can still be changed. */
    #[\PHPUnit\Framework\Attributes\TestWith([1, '1 program'])]
    #[\PHPUnit\Framework\Attributes\TestWith([2, '2 programy'])]
    #[\PHPUnit\Framework\Attributes\TestWith([5, '5 programů'])]
    public function testChosenProgrammesAreCounted(int $count, string $words): void
    {
        $app = $this->beforeSablona([true, true, true, 'ist'], array_slice((new LocalProgramProvider(dirname(__DIR__, 2) . '/events/sablona27/fixtures', $this->stubState))->getPrograms(), 0, $count));
        $this->pair($app);
        $html = (string) $this->request($app, 'GET', '/')->getBody();

        self::assertStringContainsString('<li class="step is-done" data-key="step-programs">', $html);
        self::assertStringContainsString("<p>Máš vybráno: $words. Měnit výběr můžeš do 1. 1. 2099.</p>", $html);
        self::assertStringContainsString('<a class="btn btn-quiet" href="/sablona27/programy/prehled">Upravit výběr</a>', $html);
    }

    /** @return list<string> the timeline's steps, in order */
    private static function steps(string $html): array
    {
        preg_match_all('/data-key="step-([a-z]+)"/', $html, $m);

        return $m[1];
    }

    /** sablona27 names both registration steps; logged out, they claim nothing. */
    public function testTheTimelineOfALoggedOutReaderStartsWithTheRegistration(): void
    {
        $html = (string) $this->request($this->beforeSablona(), 'GET', '/')->getBody();

        self::assertSame(['login', 'payment', 'sfh', 'programs', 'reminders', 'meet'], self::steps($html));
        self::assertStringNotContainsString('is-done', $html);
        self::assertStringContainsString('<p>Po přihlášení tu uvidíš, jestli máš zaplaceno.</p>', $html);
    }

    /** @return iterable<string, array{array{bool|null, bool|null, bool|null, string|null}, list<string>, string|null, string}> */
    public static function registrations(): iterable
    {
        yield 'paid, the questionnaire missing' => [[true, false, true, 'ist'], ['login', 'payment'], 'sfh', '<p>Máš zaplaceno.</p>'];
        yield 'a patrol with everything done' => [[true, true, true, 'pl'], ['login', 'payment', 'sfh'], 'programs', '<p>Tvoje patrola zaplatila.</p>'];
        yield 'a patrol that has not paid' => [[false, false, true, 'pl'], ['login'], 'payment', 'Tvoje patrola ještě nezaplatila.'];
        yield 'not paid, the questionnaire done' => [[false, true, true, 'ist'], ['login', 'sfh'], 'payment', 'Ještě nemáš zaplaceno.'];
        yield 'a source that does not say' => [[null, null, null, null], ['login'], 'programs', 'Jestli je zaplaceno, teď nevíme. Podívej se do KissJ.'];
    }

    /**
     * What the source says of the reader's registration is checked off, the first missing step is the current one.
     *
     * @param array{bool|null, bool|null, bool|null, string|null} $state paid, sfh, sfhRequired and role
     * @param list<string> $done
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('registrations')]
    public function testTheTimelineChecksOffWhatIsDone(array $state, array $done, ?string $current, string $line): void
    {
        $app = $this->beforeSablona($state, []);
        $this->pair($app);
        $html = (string) $this->request($app, 'GET', '/')->getBody();

        // the title is the task's name, done or not
        self::assertStringContainsString('Zaplať účastnický poplatek</h3>', $html);

        preg_match_all('/<li class="step is-done" data-key="step-([a-z]+)"/', $html, $m);
        self::assertSame($done, $m[1]);
        preg_match('/data-key="step-([a-z]+)" aria-current="step"/', $html, $m);
        self::assertSame($current, $m[1] ?? null);
        self::assertStringContainsString($line, $html);
    }

    public function testARoleThatNeedsNoSafeFromHarmHasNoStepForIt(): void
    {
        $app = $this->beforeSablona([true, false, false, 'guest']);
        $this->pair($app);

        self::assertSame(['login', 'payment', 'programs', 'reminders', 'meet'], self::steps((string) $this->request($app, 'GET', '/')->getBody()));
    }

    /**
     * sablona27 half a year before its start.
     *
     * @param array{bool|null, bool|null, bool|null, string|null}|null $state paid, sfh, sfhRequired and role; null for the fixture's own
     * @param list<array<string, mixed>>|null $programmes what the reader has chosen; null for the source's own
     */
    private function beforeSablona(?array $state = null, ?array $programmes = null): \Slim\App
    {
        $local = new LocalProgramProvider(dirname(__DIR__, 2) . '/events/sablona27/fixtures', $this->stubState);

        return $this->createApp('sablona27', [
            ClockInterface::class => new FixedClock(new DateTimeImmutable('2026-12-25T12:00:00+01:00')),
            ProgramProviderInterface::class => $state === null ? $local : new class ($local, $state, $programmes) extends DelegatingProvider {
                /**
                 * @param array{bool|null, bool|null, bool|null, string|null} $state
                 * @param list<array<string, mixed>>|null $programmes
                 */
                public function __construct(ProgramProviderInterface $inner, private readonly array $state, private readonly ?array $programmes)
                {
                    parent::__construct($inner);
                }

                public function getParticipant(string $sessionToken): Participant
                {
                    $read = parent::getParticipant($sessionToken);
                    [$paid, $sfh, $sfhRequired, $role] = $this->state;

                    return new Participant($read->id, $read->nickname, $this->programmes ?? $read->programmes, $role, null, $paid, $sfh, $sfhRequired);
                }
            },
        ]);
    }

    // --- from the start ----------------------------------------------------------

    public function testFromTheStartTodaysDateAndTheNotificationsShow(): void
    {
        $messages = new MessageRepository(self::memoryDb());
        // the app first: it sets the process's zone to Prague, which the stamps are written
        // in, so the run does not depend on the zone PHP started in
        $app = $this->fixture('listed-past', [MessageRepository::class => $messages]);
        $messages->add(event: 'listed-past', programmeId: null, role: null, subcamp: null, targetLabel: 'Všem', title: 'Dnešní zpráva', body: 'dnes', signature: 'Lung', sent: 0, removed: 0, unreached: null);
        $messages->add(event: 'listed-past', programmeId: null, role: null, subcamp: null, targetLabel: 'Všem', title: 'Starší zpráva', body: 'předevčírem', signature: 'Lung', sent: 0, removed: 0, unreached: null, at: new \DateTimeImmutable('-2 days'));
        $html = (string) $this->request($app, 'GET', '/')->getBody();

        // the server's day, and the device clock's once www/js/home/countdown.js redraws it
        self::assertMatchesRegularExpression('#<h2 class="home-date" data-home-date>(Pondělí|Úterý|Středa|Čtvrtek|Pátek|Sobota|Neděle) \d{1,2}\. \d{1,2}\.</h2>#u', $html);
        // today's as full cards, the same markup as on Informace; the older one only there
        self::assertMatchesRegularExpression('#<div class="news" data-key="message-\d+">\s*<p><strong>Dnešní zpráva</strong> <small class="news-when" data-sent-at="\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d\+0[12]:00">[^<]+</small></p>\s*<p class="news-body">dnes</p>#u', $html);
        self::assertStringNotContainsString('Starší zpráva', $html);
        self::assertStringContainsString('<a class="btn btn-quiet" href="/listed-past/informace">Starší notifikace</a>', $html);
        self::assertStringNotContainsString('class="emergency', $html);
        self::assertStringNotContainsString('data-countdown', $html);
        self::assertStringNotContainsString('Co tě čeká', $html);
    }

    /**
     * The roles fixture event has no dates, so Domů shows today's notifikace; participants
     * 1 and 2 hold `ist`, participant 3 `tl`, and a role message is for a paired reader of
     * that role only, under a `Pro:` line.
     */
    public function testARoleMessageIsShownOnlyToThatRole(): void
    {
        $messages = new MessageRepository(self::memoryDb());
        // the app first: it sets the process's zone to Prague, which the stamps are written in
        $ist = $this->fixture('roles', [MessageRepository::class => $messages]);
        $messages->add(event: 'roles', programmeId: null, role: 'ist', subcamp: null, targetLabel: 'IST', title: 'Jen IST', body: 'a', signature: 'Lung', sent: 0, removed: 0, unreached: 0);
        $messages->add(event: 'roles', programmeId: null, role: null, subcamp: null, targetLabel: 'Všem', title: 'Pro všechny', body: 'b', signature: 'Lung', sent: 0, removed: 0, unreached: null);

        $this->loginAs($ist, 1);
        $html = (string) $this->request($ist, 'GET', '/')->getBody();
        self::assertMatchesRegularExpression('#<p><strong>Jen IST</strong> <small[^>]*>[^<]*</small></p>\s*<p class="news-programme">Pro: IST</p>#u', $html);
        self::assertStringContainsString('Pro všechny', $html);
        self::assertSame(1, substr_count($html, 'class="news-programme"'), 'the message for everyone has no Pro: line');

        foreach (['tl' => 3, 'logged out' => null] as $reader => $participant) {
            $_SESSION = [];
            $app = $this->fixture('roles', [MessageRepository::class => $messages]);
            if ($participant !== null) {
                $this->loginAs($app, $participant);
            }
            $html = (string) $this->request($app, 'GET', '/')->getBody();
            self::assertStringContainsString('Pro všechny', $html, $reader);
            self::assertStringNotContainsString('Jen IST', $html, $reader);
            self::assertStringNotContainsString('Pro: ', $html, $reader);
        }
    }

    /** As a role message: a subcamp message is for a paired reader of that subcamp only, `ot` included. */
    public function testASubcampMessageIsShownOnlyToThatSubcamp(): void
    {
        $messages = new MessageRepository(self::memoryDb());
        // the app first: it sets the process's zone to Prague, which the stamps are written in
        $orange = $this->fixture('roles', [MessageRepository::class => $messages]);
        $messages->add(event: 'roles', programmeId: null, role: null, subcamp: 'orange', targetLabel: 'Oranžový subcamp', title: 'Jen oranžoví', body: 'a', signature: 'Lung', sent: 0, removed: 0, unreached: 0);
        $messages->add(event: 'roles', programmeId: null, role: null, subcamp: null, targetLabel: 'Všem', title: 'Pro všechny', body: 'b', signature: 'Lung', sent: 0, removed: 0, unreached: null);

        $this->loginAs($orange, 3);
        $html = (string) $this->request($orange, 'GET', '/')->getBody();
        self::assertMatchesRegularExpression('#<p><strong>Jen oranžoví</strong> <small[^>]*>[^<]*</small></p>\s*<p class="news-programme">Pro: Oranžový subcamp</p>#u', $html);
        self::assertStringContainsString('Pro všechny', $html);

        foreach (['green' => 2, 'ot' => 4, 'logged out' => null] as $reader => $participant) {
            $_SESSION = [];
            $app = $this->fixture('roles', [MessageRepository::class => $messages]);
            if ($participant !== null) {
                $this->loginAs($app, $participant);
            }
            $html = (string) $this->request($app, 'GET', '/')->getBody();
            self::assertStringContainsString('Pro všechny', $html, $reader);
            self::assertStringNotContainsString('Jen oranžoví', $html, $reader);
            self::assertStringNotContainsString('Pro: ', $html, $reader);
        }
    }

    public function testAnEventWithoutDatesRendersAsDuringIt(): void
    {
        $html = (string) $this->request($this->createApp('obrok19'), 'GET', '/')->getBody();

        self::assertStringContainsString('class="home-date"', $html);
        self::assertStringNotContainsString('data-countdown', $html);
    }

    // --- every phase ---------------------------------------------------------------

    /** @return iterable<string, array{string}> */
    public static function phases(): iterable
    {
        yield 'before, window not open' => ['window-before'];
        yield 'before, window open' => ['window-open'];
        yield 'after the end' => ['listed-past'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('phases')]
    public function testALoggedOutReaderIsAskedToLogInInEveryPhase(string $slug): void
    {
        $html = (string) $this->request($this->fixture($slug), 'GET', '/')->getBody();
        $name = \App\EventConfig::load(dirname(__DIR__) . '/fixtures/events', $slug)->shortName ?? \App\EventConfig::load(dirname(__DIR__) . '/fixtures/events', $slug)->name;

        if ($slug !== 'listed-past') {
            // before the start it is the timeline's first step
            self::assertMatchesRegularExpression('#<li class="step" data-key="step-login" aria-current="step">\s*<h3>Zaregistruj se na akci a přihlas se</h3>.*?<a class="btn" href="/' . $slug . '/profil">Přihlásit se</a>#su', $html);
            self::assertStringNotContainsString('pair-card', $html);

            return;
        }
        self::assertStringContainsString(self::PAIR_CARD . '<h2>Už jsi registrovaný na ' . htmlspecialchars($name) . '?</h2><p>Přihlas se údaji ze své registrace, ať nepřijdeš o notifikace, výběr programů a upozornění v průběhu akce!</p><a class="btn" href="/' . $slug . '/profil">Přihlásit se</a></section>', $html);
        // under the logo
        self::assertGreaterThan(strpos($html, 'mainLogo'), strpos($html, self::PAIR_CARD));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('phases')]
    public function testAPairedReaderIsNotAskedToLogIn(string $slug): void
    {
        $app = $this->fixture($slug);
        $this->pair($app);

        self::assertStringNotContainsString('pair-card', (string) $this->request($app, 'GET', '/')->getBody());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('phases')]
    public function testTheInstallAndNotificationsCardsShowInEveryPhase(string $slug): void
    {
        $html = (string) $this->request($this->fixture($slug), 'GET', '/')->getBody();
        $config = \App\EventConfig::load(dirname(__DIR__) . '/fixtures/events', $slug);
        $name = $config->shortName ?? $config->name;

        if ($slug !== 'listed-past') {
            // before the start the two are buttons of one step, on the same hooks
            self::assertMatchesRegularExpression('#<li class="step step-reminders" data-key="step-reminders">\s*<h3><span class="step-done">Hotovo: </span>Ulož si aplikaci na plochu a zapni notifikace</h3>#u', $html);
            foreach (['data-install-card', 'data-install="offer"', 'data-install-how', 'data-install="ios"', 'data-install="android"', 'data-install="inApp"', 'data-push-card', 'data-push-toggle', 'data-push-on'] as $hook) {
                self::assertSame(1, preg_match_all('/' . $hook . '(?![-\w])/', $html), $hook);
            }

            return;
        }
        self::assertStringContainsString('<section class="install-card" aria-label="Instalace" data-install-card data-key="install-card" data-morph-keep="hidden" hidden>', $html);
        self::assertStringContainsString('<h2>Ulož si ' . htmlspecialchars($name) . ' na plochu</h2>', $html);
        self::assertStringContainsString('<button type="button" class="btn btn-quiet install-btn">Uložit jako aplikaci</button>', $html);
        self::assertStringNotContainsString('Aktivuj si notifikace', $html);
        // the notifications have a card of their own, right after the install card
        self::assertStringNotContainsString('Zapni si upozornění', $html);
        self::assertStringContainsString('<section class="push-card" aria-label="Notifikace" data-push-card data-key="push-card" data-morph-keep="hidden" hidden>', $html);
        self::assertStringContainsString('<h2>Notifikace</h2>', $html);
        self::assertStringContainsString('<p class="push-intro">Pošleme ti změny programu a důležité zprávy od organizátorů.</p>', $html);
        self::assertStringContainsString('<p class="push-enable"><button type="button" class="btn btn-quiet" data-push-toggle>Zapnout notifikace</button></p>', $html);
        self::assertStringContainsString('<p class="push-status" role="status" data-morph-keep="hidden" hidden></p>', $html);
        self::assertGreaterThan(strpos($html, 'data-install-card'), strpos($html, 'data-push-card'));
        self::assertSame(1, substr_count($html, 'data-push-card'));
        self::assertStringNotContainsString('data-push-on', $html); // Profil's line, and the timeline's
        self::assertStringNotContainsString('Povolit notifikace', $html);
        // the app bar keeps the event's mark on Domů as on every screen
        self::assertStringContainsString('<img class="appbar-logo" src="events/obrok19/Obrok19_minilogo.png" alt="">', $html);
    }

    /** The card is the push feature's: an event without it renders none, on Domů or Profil. */
    public function testAnEventWithoutPushHasNoNotificationsCard(): void
    {
        $app = $this->fixture('programs');
        foreach (['/', '/profil'] as $path) {
            $html = (string) $this->request($app, 'GET', $path)->getBody();

            self::assertStringNotContainsString('data-push-card', $html, $path);
            self::assertStringNotContainsString('data-push-toggle', $html, $path);
        }
    }

    // --- Můj program -------------------------------------------------------------

    /**
     * The server picks the cards and writes their leads, so a reader without JavaScript sees
     * the right ones; www/js/home/nextup.js draws them again from the device clock. At 13:30
     * on 18 Sep, inside the camp: 5, 10 and 26 are over, 31 starts within the hour, 45 and 50
     * come next.
     */
    public function testAPairedParticipantsNextProgrammesArePickedByTheServer(): void
    {
        $app = $this->createApp('korbo26', [ClockInterface::class => new FixedClock(new \DateTimeImmutable('2026-09-18T13:30:00+02:00'))]);
        $this->pair($app);
        $html = (string) $this->request($app, 'GET', '/')->getBody();

        // all six of the fixture participant's programmes are there for the device clock;
        // the preregistered 3 and 36 are in no participant's list kissj sends (a known
        // limitation: which ones are this participant's needs their role from kissj)
        self::assertSame(6, substr_count($html, 'class="link-card is-highlight next-card"'));
        // each card links to its programme's sheet in Moje, and 36 and 3 have none
        preg_match_all('#class="link-card is-highlight next-card" href="([^"]*)"#', $html, $hrefs);
        self::assertSame(
            [
                '/korbo26/programy/moje#section-6-program-5',
                '/korbo26/programy/moje#section-1-program-10',
                '/korbo26/programy/moje#section-1-program-26',
                '/korbo26/programy/moje#section-3-program-31',
                '/korbo26/programy/moje#section-3-program-45',
                '/korbo26/programy/moje#section-1-program-50',
            ],
            $hrefs[1],
        );
        // the three not yet over are shown with their leads, the ones over stay hidden
        preg_match_all('#data-key="(\d+)"[^>]*data-deep-link( hidden)?>.*?<p class="next-lead" data-next-lead>([^<]*)</p>#s', $html, $cards, PREG_SET_ORDER);
        self::assertSame(
            [
                ['5', ' hidden', ''],
                ['10', ' hidden', ''],
                ['26', ' hidden', ''],
                ['31', '', 'Za 30 min · 14:00'],
                ['45', '', '11:00 · Nástěnka'],
                ['50', '', '16:00'],
            ],
            array_map(static fn(array $card): array => [$card[1], $card[2], $card[3]], $cards),
        );
        self::assertStringContainsString('<section class="next-up" aria-label="Tvůj program" data-next-up>', $html);
        self::assertStringContainsString('<h2>Můj program</h2>', $html);
        // 45: Street magic, 11:00–15:00 on 19 Sep at Nástěnka, in the section Kulturní
        self::assertMatchesRegularExpression('#<a class="link-card is-highlight next-card" href="/korbo26/programy/moje\#section-3-program-45" data-key="45" data-start="2026-09-19T11:00:00\+02:00" data-end="2026-09-19T15:00:00\+02:00" data-time="11:00" data-until="do 15:00" data-location="Nástěnka" data-deep-link>#', $html);
        self::assertMatchesRegularExpression('#data-key="45".*?<p class="next-lead" data-next-lead>11:00 · Nástěnka</p>.*?<p class="next-section">Kulturní</p>#s', $html);
        // 31 has no location: no attribute, so the shell leaves the place out
        self::assertMatchesRegularExpression('#data-key="31" data-start="[^"]+" data-end="[^"]+" data-time="14:00" data-until="do 15:00" data-deep-link>#', $html);
        // after today's notifications, before the install card
        self::assertLessThan(strpos($html, 'data-install-card'), strpos($html, 'data-next-up'));
        self::assertGreaterThan(strpos($html, 'home-date'), strpos($html, 'data-next-up'));
    }

    /** kissj stores no enrolment for an auto-enrolled programme: it is in no list, yet the reader's. */
    public function testNextUpCanBeAnAutoenrolledProgramme(): void
    {
        $app = $this->createApp('korbo26', [
            ClockInterface::class => new FixedClock(new DateTimeImmutable('2026-09-16T09:30:00+02:00')),
            ProgramProviderInterface::class => $this->autoenrolledProvider(),
        ]);
        $this->pair($app);
        $html = (string) $this->request($app, 'GET', '/')->getBody();

        self::assertMatchesRegularExpression('#<a class="link-card is-highlight next-card" href="[^"]*" data-key="900" data-start="2026-09-16T10:00:00\+02:00"[^>]* data-deep-link>#', $html);
        self::assertMatchesRegularExpression('#data-key="900"[^>]*data-deep-link>.*?<p class="next-lead" data-next-lead>Za 30 min#s', $html);
    }

    /** A message to a programme the reader is auto-enrolled in is listed on Domů and on Informace alike. */
    public function testAMessageToAnAutoenrolledProgrammeShowsOnHomeAndInfo(): void
    {
        $messages = new MessageRepository(self::memoryDb());
        $messages->add(event: 'korbo26', programmeId: 900, role: null, subcamp: null, targetLabel: 'Program', title: 'Sraz před nástupem', body: 'a', signature: 'Lung', sent: 0, removed: 0, unreached: 0);
        $app = $this->createApp('korbo26', [
            MessageRepository::class => $messages,
            ProgramProviderInterface::class => $this->autoenrolledProvider(),
        ]);
        $this->pair($app);

        foreach (['/', '/informace'] as $path) {
            $html = (string) $this->request($app, 'GET', $path)->getBody();
            self::assertStringContainsString('Sraz před nástupem', $html, $path);
            self::assertStringContainsString('Slavnostní nástup', $html, $path);
        }
    }

    private function autoenrolledProvider(): DelegatingProvider
    {
        return new class (new LocalProgramProvider(dirname(__DIR__, 2) . '/events/korbo26/fixtures', $this->stubState)) extends DelegatingProvider {
            public function getPrograms(): array
            {
                return [...parent::getPrograms(), Programme::fromArray([
                    'id' => 900,
                    'name' => 'Slavnostní nástup',
                    'section' => ['id' => 2],
                    'start' => ['date' => '2026-09-16 10:00:00'],
                    'end' => ['date' => '2026-09-16 11:00:00'],
                    'preregistered' => true,
                    'targetRoles' => ['tp'],
                ]) ?? throw new LogicException('not a programme row')];
            }

            public function getParticipant(string $sessionToken): Participant
            {
                $participant = parent::getParticipant($sessionToken);

                return new Participant($participant->id, $participant->nickname, $participant->programmes, 'tp', null);
            }
        };
    }

    public function testOnceEverythingIsOverTheBoxAndEveryCardWaitForTheDeviceClock(): void
    {
        $app = $this->createApp('korbo26');
        $this->pair($app);
        $html = (string) $this->request($app, 'GET', '/')->getBody();

        // korbo26 is over: the server hides the box and every card, the shell shows them for a clock in the camp
        self::assertStringContainsString('<section class="next-up" aria-label="Tvůj program" data-next-up hidden>', $html);
        self::assertSame(6, preg_match_all('#class="link-card is-highlight next-card"[^>]* data-deep-link hidden>#', $html));
        self::assertSame(6, substr_count($html, '<p class="next-lead" data-next-lead></p>'));
    }

    public function testLoggedOutThereIsNoNextProgramme(): void
    {
        $html = (string) $this->request($this->createApp('korbo26'), 'GET', '/')->getBody();

        self::assertStringNotContainsString('data-next-up', $html);
    }

    /** kissj's 401 on the participant read: the reader is logged out and Profil says why. */
    public function testAnExpiredSessionLogsOutAndProfilSaysWhy(): void
    {
        $provider = new class (new \App\Program\LocalProgramProvider(dirname(__DIR__, 2) . '/events/korbo26/fixtures', $this->stubState)) extends DelegatingProvider {
            public bool $expired = false;

            public function getParticipant(string $sessionToken): \App\Program\Participant
            {
                if ($this->expired) {
                    throw new \App\Program\SessionExpiredException();
                }

                return parent::getParticipant($sessionToken);
            }
        };
        $app = $this->createApp('korbo26', [\App\Program\ProgramProviderInterface::class => $provider]);
        $this->pair($app);
        $provider->expired = true;

        $response = $this->request($app, 'GET', '/');
        $html = (string) $response->getBody();
        // marked, so the worker keeps this page out of the offline copy
        self::assertSame('1', $response->getHeaderLine('X-Toast'));
        self::assertStringNotContainsString('data-next-up', $html);
        self::assertStringNotContainsString('tab-avatar', $html);
        // the page renders logged out, and says why in a toast (Task 13 left it to Task 14)
        self::assertStringContainsString(self::PAIR_CARD, $html);
        self::assertStringContainsString('<p><strong>Odhlášeno</strong><span>Propojení s KissJ už neplatí, přihlas se znovu.</span></p>', $html);
        // the loader's warm-up (a fragment) reads Profil first; the reader's own visit still sees the line
        $fragment = (string) $this->request($app, 'GET', '/profil', headers: ['X-Screen' => '1'])->getBody();
        self::assertStringContainsString('Propojení s KissJ už neplatí, přihlas se znovu.', $fragment);
        $profile = (string) $this->request($app, 'GET', '/profil')->getBody();
        self::assertStringContainsString('Propojení s KissJ už neplatí, přihlas se znovu.', $profile);
        self::assertStringContainsString('Nejsi přihlášen', $profile);

        // a new pairing start is the reader acting on it: the line goes
        $this->request($app, 'POST', '/profil/propojit');
        self::assertStringNotContainsString('Propojení s KissJ už neplatí', (string) $this->request($app, 'GET', '/profil')->getBody());
    }

    /** An outage is not a logout: the cards are left out and the reader stays paired. */
    public function testAnOutageKeepsTheReaderPaired(): void
    {
        $provider = new class (new \App\Program\LocalProgramProvider(dirname(__DIR__, 2) . '/events/korbo26/fixtures', $this->stubState)) extends DelegatingProvider {
            public bool $down = false;

            public function getParticipant(string $sessionToken): \App\Program\Participant
            {
                if ($this->down) {
                    throw new \App\Program\ProgramUnavailableException('down');
                }

                return parent::getParticipant($sessionToken);
            }

            public function getSections(): array
            {
                if ($this->down) {
                    throw new \App\Program\ProgramUnavailableException('down');
                }

                return parent::getSections();
            }

            public function getRegistrationWindow(): \App\Program\RegistrationWindow
            {
                if ($this->down) {
                    throw new \App\Program\ProgramUnavailableException('down');
                }

                return parent::getRegistrationWindow();
            }
        };
        $app = $this->createApp('korbo26', [\App\Program\ProgramProviderInterface::class => $provider]);
        $this->pair($app);
        $provider->down = true;

        $response = $this->request($app, 'GET', '/');
        $html = (string) $response->getBody();
        self::assertSame(200, $response->getStatusCode());
        self::assertStringNotContainsString('data-next-up', $html);
        self::assertStringContainsString('<span class="tab-avatar" aria-hidden="true">JN</span>', $html);
    }

    /** Before the start the window is the only provider read; its outage only drops the card. */
    public function testAWindowOutageLeavesTheCardOut(): void
    {
        $provider = new class (new \App\Program\LocalProgramProvider(dirname(__DIR__) . '/fixtures/events/window-before/fixtures', $this->stubState)) extends DelegatingProvider {
            public function getRegistrationWindow(): \App\Program\RegistrationWindow
            {
                throw new \App\Program\ProgramUnavailableException('down');
            }
        };
        $response = $this->request($this->fixture('window-before', [\App\Program\ProgramProviderInterface::class => $provider]), 'GET', '/');
        $html = (string) $response->getBody();

        self::assertSame(200, $response->getStatusCode());
        self::assertStringNotContainsString('Přihlašování na programy', $html);
        self::assertStringContainsString('data-countdown', $html);
    }
}
