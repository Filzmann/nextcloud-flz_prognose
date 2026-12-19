<?php

declare(strict_types=1);

/**
 * ZM-03-Vertragstest (beauftragt 28.11.2026, Simon): verbindliche Festlegungen
 * zu Kennzahlen, Quelle, Zeitbezug, Mindestmengen und Fehlinterpretationsschutz.
 *
 * Invarianten:
 * - Kennzahlen pro Team x Kalendermonat: Soll (plannedShifts), Ist (reportedDays,
 *   eindeutige UID-Tage), Fehlbedarf gap = max(0, Soll - Ist), Abdeckungsquote
 *   coverage = round(Ist / Soll, 4), undefiniert (null) bei Soll = 0.
 * - Quelle: PlannedShiftQueryEvent (flzplaner V1) = Soll, CapacityQueryEvent
 *   (flz_kapazitaet V1) = Ist; providerStatus muss alle drei Provider ausweisen;
 *   fail-closed bei Provider-Fehlern (leere Ist-Werte, Status UNAVAILABLE).
 * - Zeitbezug: Instanz-Zeitzone (nie Browser-lokal), from/to inklusive
 *   Kalendertage, Abfrage [from 00:00, to+1 00:00) in Instanz-Zeitzone,
 *   max. 366 Kalendertage, Planungsmonat = Kalendermonat YYYY-MM.
 * - Mindestmengen: k = 5 auf jede Ausgab zelle (Team x Monat); Restzellen-
 *   Unterdrückung pro Monat (genau eine k-unterdrückte Zelle + sichtbare Zellen
 *   => größte sichtbare Zelle wird mit unterdrückt); suppressedCells zählt alle
 *   unterdrückten Zellen.
 * - Fehlinterpretationsschutz: interpretationNotice in jedem Response;
 *   exakte Schlüssel-Whitelist (keine Scores/Rankings/Diagnosen-Felder).
 */

namespace OCP\EventDispatcher {
    class Event { public function __construct() {} }
    interface IEventListener { public function handle(Event $event): void; }
    interface IEventDispatcher {
        public function dispatchTyped(object $event): void;
    }
}

namespace OCP\App {
    interface IAppManager { public function getEnabledApps(): array; }
}

namespace {
    require_once __DIR__ . '/../bootstrap.php';

    use OCA\FlzKapazitaet\PublicApi\V1\CapacityInterval;
    use OCA\FlzKapazitaet\PublicApi\V1\CapacityQueryEvent;
    use OCA\FlzPlaner\PublicApi\V1\PlannedShiftQueryEvent;
    use OCA\FlzPlaner\PublicApi\V1\PlannedShiftSummary;
    use OCA\FlzPrognose\Service\HeadcountForecastService;
    use OCA\FlzPrognose\Service\InstanceTimezone;
    use OCA\FlzPrognose\Service\OrganizationSnapshotGateway;
    use OCA\FlzPrognose\Service\PlanerTeamGateway;
    use function OCA\LocalBase\Tests\Support\assertSameValue;

    final class Zm03DispatcherFake implements \OCP\EventDispatcher\IEventDispatcher {
        /** @var array<string,callable(object):void> */
        public array $handlers = [];
        /** @var list<object> */
        public array $dispatched = [];

        public function dispatchTyped(object $event): void {
            $this->dispatched[] = $event;
            $handler = $this->handlers[$event::class] ?? null;
            if ($handler !== null) $handler($event);
        }
    }

    final class Zm03OrganizationFake extends OrganizationSnapshotGateway {
        public function __construct() {}
        public function snapshot(): array {
            return ['status' => 'AVAILABLE', 'ebGroup' => 'EB', 'areaKeys' => ['b1']];
        }
    }

    final class Zm03TeamsFake extends PlanerTeamGateway {
        public function __construct(private array $teams) {}
        public function teamsWithMembers(array $bureauKeys): array {
            return ['status' => 'AVAILABLE', 'teams' => $this->teams];
        }
    }

    final class Zm03TimezoneFake extends InstanceTimezone {
        public function __construct(private string $name) {}
        public function zone(): \DateTimeZone { return new \DateTimeZone($this->name); }
    }

    // --- Szenario A: Kennzahlen, k=5, Restzellen ------------------------------
    $dispatcher = new Zm03DispatcherFake();
    $dispatcher->handlers[PlannedShiftQueryEvent::class] = static function (PlannedShiftQueryEvent $event): void {
        $event->add(new PlannedShiftSummary('team-a', '2026-09', 10));
        $event->add(new PlannedShiftSummary('team-b', '2026-09', 4));
        $event->add(new PlannedShiftSummary('team-c', '2026-09', 8));
        $event->add(new PlannedShiftSummary('team-a', '2026-10', 6));
        $event->add(new PlannedShiftSummary('team-c', '2026-10', 0));
    };
    $dispatcher->handlers[CapacityQueryEvent::class] = static function (CapacityQueryEvent $event): void {
        $event->add(new CapacityInterval('u1', '2026-09-10'));
        $event->add(new CapacityInterval('u1', '2026-09-11')); // Doppelmeldung: zählt einmal
        $event->add(new CapacityInterval('u2', '2026-09-10'));
        $event->add(new CapacityInterval('u9', '2026-09-10')); // team-b (unterdrückt) -> ist bleibt 0
        $event->add(new CapacityInterval('v1', '2026-09-12'));
    };
    $teams = new Zm03TeamsFake([
        'team-a' => ['u1', 'u2', 'u3', 'u4', 'u5', 'u6'], // 6 -> sichtbar
        'team-b' => ['u7', 'u8', 'u9'],                   // 3 -> k-Unterdrückung
        'team-c' => ['v1', 'v2', 'v3', 'v4', 'v5', 'v6', 'v7'], // 7 -> sichtbar
    ]);
    $service = new HeadcountForecastService($dispatcher, new Zm03OrganizationFake(), $teams);
    $result = $service->forecast('2026-09-01', '2026-10-31');

    // Top-Level-Whitelist: keine Score-/Ranking-/Diagnose-Felder
    $topKeys = array_keys($result);
    sort($topKeys);
    assertSameValue(
        ['from', 'interpretationNotice', 'minGroupSize', 'providerStatus', 'rows', 'suppressedCells', 'timezone', 'to'],
        $topKeys,
        'Response-Top-Level muss exakt der Whitelist entsprechen (Fehlinterpretationsschutz: keine Zusatzfelder).'
    );
    assertSameValue(5, $result['minGroupSize'], 'k = 5 muss ausgewiesen werden.');
    assertSameValue('UTC', $result['timezone'] ?? null, 'Ohne Instanz-Zeitzone muss UTC als fachliche Zeitzone ausgewiesen werden.');

    // providerStatus muss alle drei Provider ausweisen
    assertSameValue(
        ['organization' => 'AVAILABLE', 'flzplaner' => 'AVAILABLE', 'flz_kapazitaet' => 'AVAILABLE'],
        $result['providerStatus'] ?? null,
        'providerStatus muss organization, flzplaner und flz_kapazitaet ausweisen.'
    );

    // interpretationNotice (Fehlinterpretationsschutz in der API)
    $notice = (string)($result['interpretationNotice'] ?? '');
    assertSameValue(true, str_contains($notice, 'Individualbezug'), 'interpretationNotice muss den fehlenden Individualbezug benennen.');
    assertSameValue(true, str_contains($notice, 'Leistungsbewertung'), 'interpretationNotice muss die fehlende Leistungsbewertung benennen.');
    assertSameValue(true, str_contains($notice, 'Entscheidungsgrundlage'), 'interpretationNotice muss benennen, dass keine Entscheidungsgrundlage für Einzelpersonen vorliegt.');

    // Restzellen: Monat 2026-09 hat genau eine k-unterdrückte Zelle (team-b) und zwei
    // sichtbare (team-a soll 10, team-c soll 8) -> die größte sichtbare Zelle (team-a)
    // wird komplementär unterdrückt. Monat 2026-10: keine Unterdrückung -> beide sichtbar.
    $rows = $result['rows'] ?? null;
    assertSameValue(true, is_array($rows), 'rows muss eine Liste sein.');
    $rowKeys = array_keys($rows[0] ?? []);
    sort($rowKeys);
    assertSameValue(
        ['coverage', 'gap', 'members', 'month', 'plannedShifts', 'reportedDays', 'teamCode'],
        $rowKeys,
        'Jede Zeile muss exakt der Kennzahlen-Whitelist entsprechen.'
    );
    assertSameValue(
        [
            ['teamCode' => 'team-a', 'month' => '2026-10', 'members' => 6, 'plannedShifts' => 6, 'reportedDays' => 0, 'gap' => 6, 'coverage' => 0.0],
            ['teamCode' => 'team-c', 'month' => '2026-09', 'members' => 7, 'plannedShifts' => 8, 'reportedDays' => 1, 'gap' => 7, 'coverage' => 0.125],
            ['teamCode' => 'team-c', 'month' => '2026-10', 'members' => 7, 'plannedShifts' => 0, 'reportedDays' => 0, 'gap' => 0, 'coverage' => null],
        ],
        $rows,
        'Restzellen-Unterdrückung: team-a 2026-09 fehlt (größte sichtbare Zelle bei genau einer k-Zelle); Ist zählt eindeutige UID-Tage; coverage = round(Ist/Soll,4), null bei Soll=0; gap = max(0, Soll-Ist).'
    );
    assertSameValue(2, $result['suppressedCells'] ?? null, 'suppressedCells zählt k-unterdrückte (team-b) + Restzelle (team-a 2026-09) = 2.');

    // --- Szenario B: genau eine sichtbare Restzelle -> wird mit unterdrückt ---
    $dispatcherB = new Zm03DispatcherFake();
    $dispatcherB->handlers[PlannedShiftQueryEvent::class] = static function (PlannedShiftQueryEvent $event): void {
        $event->add(new PlannedShiftSummary('team-x', '2026-09', 5));
        $event->add(new PlannedShiftSummary('team-y', '2026-09', 5));
    };
    $teamsB = new Zm03TeamsFake([
        'team-x' => ['x1', 'x2', 'x3', 'x4', 'x5', 'x6'],
        'team-y' => ['y1', 'y2'],
    ]);
    $resultB = (new HeadcountForecastService($dispatcherB, new Zm03OrganizationFake(), $teamsB))->forecast('2026-09-01', '2026-09-30');
    assertSameValue([], $resultB['rows'], 'Bei genau einer k-unterdrückten Zelle darf die einzelne sichtbare Restzelle nicht ausgegeben werden.');
    assertSameValue(2, $resultB['suppressedCells'], 'Restzelle und k-Zelle werden beide gezählt.');

    // --- Szenario C: zwei k-unterdrückte Zellen -> sichtbare bleibt sichtbar ---
    $dispatcherC = new Zm03DispatcherFake();
    $dispatcherC->handlers[PlannedShiftQueryEvent::class] = static function (PlannedShiftQueryEvent $event): void {
        $event->add(new PlannedShiftSummary('team-p', '2026-09', 5));
        $event->add(new PlannedShiftSummary('team-q', '2026-09', 5));
        $event->add(new PlannedShiftSummary('team-r', '2026-09', 5));
    };
    $teamsC = new Zm03TeamsFake([
        'team-p' => ['p1', 'p2', 'p3', 'p4', 'p5'],
        'team-q' => ['q1', 'q2'],
        'team-r' => ['r1', 'r2', 'r3'],
    ]);
    $resultC = (new HeadcountForecastService($dispatcherC, new Zm03OrganizationFake(), $teamsC))->forecast('2026-09-01', '2026-09-30');
    assertSameValue(['team-p'], array_column($resultC['rows'], 'teamCode'), 'Bei zwei k-unterdrückten Zellen ist keine Einzelableitung möglich; die sichtbare Zelle bleibt.');
    assertSameValue(2, $resultC['suppressedCells'], 'Zwei k-Zellen werden gezählt, keine Restzelle.');

    // --- Szenario D: k-Grenze 5/4 in getrennten Monaten ------------------------
    $dispatcherD = new Zm03DispatcherFake();
    $dispatcherD->handlers[PlannedShiftQueryEvent::class] = static function (PlannedShiftQueryEvent $event): void {
        $event->add(new PlannedShiftSummary('team-five', '2026-09', 5));
        $event->add(new PlannedShiftSummary('team-four', '2026-10', 5));
    };
    $teamsD = new Zm03TeamsFake([
        'team-five' => ['a', 'b', 'c', 'd', 'e'],
        'team-four' => ['a', 'b', 'c', 'd'],
    ]);
    $resultD = (new HeadcountForecastService($dispatcherD, new Zm03OrganizationFake(), $teamsD))->forecast('2026-09-01', '2026-10-31');
    assertSameValue(['team-five'], array_column($resultD['rows'], 'teamCode'), 'k=5 ist die Untergrenze und muss durchlassen, k=4 unterdrücken.');
    assertSameValue(1, $resultD['suppressedCells'], 'Das 4er-Team wird unterdrückt; ohne sichtbare Restzelle im selben Monat.');

    // --- Szenario E: fail-closed bei Provider-Fehler (Kapazität) ----------------
    $dispatcherE = new Zm03DispatcherFake();
    $dispatcherE->handlers[PlannedShiftQueryEvent::class] = static function (PlannedShiftQueryEvent $event): void {
        $event->add(new PlannedShiftSummary('team-a', '2026-09', 10));
    };
    $dispatcherE->handlers[CapacityQueryEvent::class] = static function (CapacityQueryEvent $event): void {
        throw new \RuntimeException('Provider defekt');
    };
    $resultE = (new HeadcountForecastService($dispatcherE, new Zm03OrganizationFake(), $teams))->forecast('2026-09-01', '2026-09-30');
    assertSameValue('UNAVAILABLE', $resultE['providerStatus']['flz_kapazitaet'] ?? null, 'Provider-Fehler muss als UNAVAILABLE ausgewiesen werden (fail-closed).');
    assertSameValue(0, $resultE['rows'][0]['reportedDays'] ?? -1, 'Ohne Kapazitätsdaten ist Ist = 0, nie ein Fallback-Wert.');
    assertSameValue(10, $resultE['rows'][0]['gap'] ?? -1, 'Fehlbedarf = Soll bei Ist = 0.');

    // --- Szenario F: Zeitbezug in der Instanz-Zeitzone --------------------------
    $dispatcherF = new Zm03DispatcherFake();
    $dispatcherF->handlers[PlannedShiftQueryEvent::class] = static function (PlannedShiftQueryEvent $event): void {};
    $serviceF = new HeadcountForecastService($dispatcherF, new Zm03OrganizationFake(), $teams, new Zm03TimezoneFake('Europe/Berlin'));
    $resultF = $serviceF->forecast('2026-10-01', '2026-10-31');
    assertSameValue('Europe/Berlin', $resultF['timezone'] ?? null, 'Die Instanz-Zeitzone muss im Response ausgewiesen werden.');
    $shiftEvent = null;
    foreach ($dispatcherF->dispatched as $event) {
        if ($event instanceof PlannedShiftQueryEvent) $shiftEvent = $event;
    }
    assertSameValue(true, $shiftEvent !== null, 'Das Soll-Event muss dispatcht werden.');
    assertSameValue('2026-10-01 00:00:00', $shiftEvent->start()->format('Y-m-d H:i:s'), 'from ist inklusiv ab 00:00 Ortszeit.');
    assertSameValue('Europe/Berlin', $shiftEvent->start()->getTimezone()->getName(), 'Die Abfragegrenzen liegen in der Instanz-Zeitzone, nicht UTC/Browser.');
    assertSameValue('2026-11-01 00:00:00', $shiftEvent->end()->format('Y-m-d H:i:s'), 'to ist inklusiv; das Abfrageende ist exklusiv to+1 Tag 00:00 Ortszeit.');

    // --- Szenario G: Zeitraumgrenzen (inklusive Kalendertage, max 366) ---------
    $okLeap = false;
    try { $service->forecast('2028-01-01', '2028-12-31'); $okLeap = true; } catch (\InvalidArgumentException) {}
    assertSameValue(true, $okLeap, 'Ein Schaltjahr (366 Kalendertage inkl. beider Endtage) muss erlaubt sein.');
    $okYear = false;
    try { $service->forecast('2027-01-01', '2028-01-01'); $okYear = true; } catch (\InvalidArgumentException) {}
    assertSameValue(true, $okYear, '366 Kalendertage (2027-01-01 bis 2028-01-01 inkl.) müssen erlaubt sein.');
    foreach ([
        ['2027-01-01', '2028-01-02'], // 367 Tage
        ['2026-10-01', '2026-09-01'], // invertiert
        ['2026-9-1', '2026-09-30'],    // Format
        ['2026-09-01', '2026-02-30'], // ungültiger Kalendertag
    ] as [$from, $to]) {
        $thrown = false;
        try { $service->forecast($from, $to); } catch (\InvalidArgumentException) { $thrown = true; }
        assertSameValue(true, $thrown, "Ungültiger Zeitraum {$from}..{$to} muss abgelehnt werden.");
    }
}
