<?php

declare(strict_types=1);

namespace OCA\FlzPrognose\Service;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\IL10N;

/**
 * ZM-03 (verbindlich entschieden 2026-12-19): aggregierte Personalbedarfsprognose
 * pro Team und Kalendermonat.
 *
 * Kennzahlen (pro Team x Monat, exakte Definition siehe docs/architecture.md):
 * - Soll (plannedShifts): aktive geplante Schicht-Slots aus PlannedShiftQueryEvent (flzplaner V1).
 * - Ist (reportedDays): eindeutige (UID, Kalendertag)-Paare mit Kapazitätsmeldung aus
 *   CapacityQueryEvent (flz_kapazitaet V1) — pro Person und Tag höchstens 1.
 * - Fehlbedarf (gap) = max(0, Soll - Ist).
 * - Abdeckungsquote (coverage) = round(Ist / Soll, 4); null (undefiniert) bei Soll = 0.
 *
 * Quelle/Fallback: read-only über öffentliche V1-Verträge; fehlende oder fehlerhafte
 * Provider liefern leere Teilergebnisse mit Status MISSING/UNAVAILABLE (fail-closed),
 * niemals Rechte und niemals interne Ersatzdaten.
 *
 * Zeitbezug: fachliche Zeitzone ist die Instanz-Zeitzone (nie Browser-lokal); from/to
 * sind inklusive Kalendertage, Abfrageintervall [from 00:00, to+1 Tag 00:00) Ortszeit,
 * höchstens 366 Kalendertage; Planungsmonat = Kalendermonat (JJJJ-MM) in Ortszeit.
 *
 * Mindestmengen: k = MIN_GROUP_SIZE auf jede Ausgab zelle (Team x Monat); Restzellen-
 * Unterdrückung pro Monat (bei genau einer k-unterdrückten Zelle wird die größte
 * sichtbare Zelle des Monats komplementär unterdrückt). Alle unterdrückten Zellen
 * werden als suppressedCells gezählt, nie ausgegeben.
 *
 * Fehlinterpretationsschutz: jedes Response enthält interpretationNotice; die
 * Response-Schlüssel sind eine exakte Whitelist (keine Scores, Rankings, Diagnosen,
 * individuellen Ausfallprognosen oder Personalentscheidungen).
 *
 * Keine Persistenz: jeder Aufruf berechnet neu.
 */
class HeadcountForecastService {
    public const MIN_GROUP_SIZE = 5;
    private const MAX_RANGE_DAYS = 366;
    public const INTERPRETATION_NOTICE = 'Aggregierte Bedarfsprognose ohne Individualbezug: keine Leistungsbewertung, keine Entscheidungsgrundlage für Einzelpersonen.';

    public function __construct(
        private IEventDispatcher $events,
        private OrganizationSnapshotGateway $organization,
        private PlanerTeamGateway $teams,
        private ?InstanceTimezone $timezone = null,
        private ?IL10N $l10n = null,
    ) {}

    /**
     * @return array{from:string,to:string,timezone:string,minGroupSize:int,providerStatus:array<string,string>,suppressedCells:int,interpretationNotice:string,rows:list<array{teamCode:string,month:string,members:int,plannedShifts:int,reportedDays:int,gap:int,coverage:?float}>}
     */
    public function forecast(string $from, string $to): array {
        $zone = $this->zone();
        $start = $this->day($from, 'from', $zone);
        $end = $this->day($to, 'to', $zone);
        if ($start > $end) throw new InvalidArgumentException($this->t('Der Zeitraum ist invertiert.'));
        $days = (int)$start->diff($end)->days + 1; // inklusive beider Endtage
        if ($days > self::MAX_RANGE_DAYS) throw new InvalidArgumentException($this->t('Der Zeitraum darf höchstens ein Jahr umfassen.'));
        // End exklusiv, damit der Abfragetag to vollständig enthalten ist
        $endExclusive = $end->modify('+1 day');

        $snapshot = $this->organization->snapshot();
        $teamCatalog = $this->teams->teamsWithMembers($snapshot['areaKeys']);
        $teamUids = [];
        $teamMembers = [];
        foreach ($teamCatalog['teams'] as $teamCode => $uids) {
            $teamUids[$teamCode] = array_values(array_unique($uids));
            $teamMembers[$teamCode] = count($teamUids[$teamCode]);
        }

        [$planned, $planerStatus] = $this->plannedShifts($start, $endExclusive, array_keys($teamUids));
        [$reported, $capacityStatus] = $this->reportedDays($start, $endExclusive, $teamUids);

        // Ausgab zellen (Team x Monat) mit k-Prüfung
        /** @var array<string,list<array{teamCode:string,month:string,members:int,plannedShifts:int,reportedDays:int,gap:int,coverage:?float}>> $cellsByMonth */
        $cellsByMonth = [];
        /** @var array<string,int> $suppressedByMonth */
        $suppressedByMonth = [];
        foreach ($planned as $summary) {
            $teamCode = $summary->teamCode();
            $month = $summary->month();
            $members = $teamMembers[$teamCode] ?? 0;
            if ($members < self::MIN_GROUP_SIZE) {
                $suppressedByMonth[$month] = ($suppressedByMonth[$month] ?? 0) + 1;
                continue;
            }
            $plannedShifts = $summary->plannedShifts();
            $reportedDays = $reported[$teamCode . '|' . $month] ?? 0;
            $cellsByMonth[$month][] = [
                'teamCode' => $teamCode,
                'month' => $month,
                'members' => $members,
                'plannedShifts' => $plannedShifts,
                'reportedDays' => $reportedDays,
                'gap' => max(0, $plannedShifts - $reportedDays),
                'coverage' => $plannedShifts > 0 ? round($reportedDays / $plannedShifts, 4) : null,
            ];
        }

        // Restzellen-Unterdrückung (komplementär): In einem Monat mit genau einer
        // k-unterdrückten Zelle ließe sich diese aus einer bekannten Monatssumme
        // und den sichtbaren Zellen rekonstruieren; daher wird die größte
        // sichtbare Zelle des Monats zusätzlich unterdrückt. Es werden keine
        // Summenzeilen ausgegeben — die Regel ist Defense-in-Depth.
        foreach ($cellsByMonth as $month => $cells) {
            if (($suppressedByMonth[$month] ?? 0) !== 1 || count($cells) < 1) continue;
            usort($cells, static fn(array $a, array $b): int => [$b['plannedShifts'], $b['reportedDays'], $a['teamCode']] <=> [$a['plannedShifts'], $a['reportedDays'], $b['teamCode']]);
            array_shift($cells); // größte sichtbare Zelle entfernen
            $suppressedByMonth[$month]++;
            $cellsByMonth[$month] = $cells;
        }

        $rows = $cellsByMonth === [] ? [] : array_merge(...array_values($cellsByMonth));
        usort($rows, static fn(array $a, array $b): int => [$a['teamCode'], $a['month']] <=> [$b['teamCode'], $b['month']]);

        return [
            'from' => $from,
            'to' => $to,
            'timezone' => $zone->getName(),
            'minGroupSize' => self::MIN_GROUP_SIZE,
            'providerStatus' => [
                'organization' => (string)$snapshot['status'],
                // flzplaner: Team-Katalog und Soll-Event; der „schlechtere“ Status gewinnt
                'flzplaner' => $this->worseStatus((string)$teamCatalog['status'], $planerStatus),
                'flz_kapazitaet' => $capacityStatus,
            ],
            'suppressedCells' => array_sum($suppressedByMonth),
            'interpretationNotice' => $this->t(self::INTERPRETATION_NOTICE),
            'rows' => $rows,
        ];
    }

    /**
     * @param list<string> $teamCodes
     * @return array{0:list<object>,1:string} PlannedShiftSummary-Liste und Provider-Status aus dem V1-Event
     */
    private function plannedShifts(DateTimeImmutable $start, DateTimeImmutable $endExclusive, array $teamCodes): array {
        $class = 'OCA\FlzPlaner\PublicApi\V1\PlannedShiftQueryEvent';
        if (!class_exists($class)) return [[], 'MISSING'];
        if ($teamCodes === []) return [[], 'AVAILABLE'];
        try {
            $event = new $class($start, $endExclusive, $teamCodes);
            $this->events->dispatchTyped($event);

            return [$event->summaries(), 'AVAILABLE'];
        } catch (\Throwable) {
            return [[], 'UNAVAILABLE'];
        }
    }

    /**
     * @param array<string,list<string>> $teamMembers
     * @return array{0:array<string,int>,1:string} teamCode|month => Anzahl eindeutiger gemeldeter Kapazitätstage (UID-Tag-Paare) und Provider-Status
     */
    private function reportedDays(DateTimeImmutable $start, DateTimeImmutable $endExclusive, array $teamMembers): array {
        $class = 'OCA\FlzKapazitaet\PublicApi\V1\CapacityQueryEvent';
        if (!class_exists($class)) return [[], 'MISSING'];
        $uidToTeam = [];
        $allUids = [];
        foreach ($teamMembers as $teamCode => $uids) {
            foreach ($uids as $uid) {
                $uidToTeam[$uid] = $teamCode;
                $allUids[] = $uid;
            }
        }
        if ($allUids === []) return [[], 'AVAILABLE'];
        try {
            $event = new $class($start, $endExclusive, array_values(array_unique($allUids)));
            $this->events->dispatchTyped($event);
            // Ein Kapazitätstag zählt pro Person genau einmal (unabhängig von Einschränkung/Notiz)
            $days = [];
            foreach ($event->capacities() as $capacity) {
                $teamCode = $uidToTeam[$capacity->employeeUid()] ?? null;
                if ($teamCode === null) continue;
                $days[$teamCode . '|' . substr($capacity->day(), 0, 7) . '|' . $capacity->employeeUid() . '|' . $capacity->day()] = true;
            }
            $counts = [];
            foreach (array_keys($days) as $dayKey) {
                [$teamCode, $month] = explode('|', $dayKey, 3);
                $key = $teamCode . '|' . $month;
                $counts[$key] = ($counts[$key] ?? 0) + 1;
            }

            return [$counts, 'AVAILABLE'];
        } catch (\Throwable) {
            return [[], 'UNAVAILABLE'];
        }
    }

    private function day(string $value, string $label, DateTimeZone $zone): DateTimeImmutable {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) throw new InvalidArgumentException($this->t('Ungültiges Datum für {field} (JJJJ-MM-TT erwartet).', ['field' => $label]));
        $day = DateTimeImmutable::createFromFormat('!Y-m-d', $value, $zone);
        if ($day === false || $day->format('Y-m-d') !== $value) throw new InvalidArgumentException($this->t('Ungültiges Datum für {field}.', ['field' => $label]));

        return $day;
    }

    private function zone(): DateTimeZone {
        return $this->timezone?->zone() ?? new DateTimeZone('UTC');
    }

    /** Liefert den „schlechteren“ zweier Provider-Status (MISSING > INCOMPATIBLE > UNAVAILABLE > INVALID > AVAILABLE). */
    private function worseStatus(string $a, string $b): string {
        $rank = ['MISSING' => 4, 'INCOMPATIBLE' => 3, 'UNAVAILABLE' => 2, 'INVALID' => 1, 'AVAILABLE' => 0];
        return ($rank[$a] ?? 0) >= ($rank[$b] ?? 0) ? $a : $b;
    }

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity (deutscher Quelltext). */
    private function t(string $text, array $parameters = []): string {
        if ($this->l10n !== null) return $this->l10n->t($text, $parameters);
        foreach ($parameters as $name => $value) {
            $text = str_replace('{' . $name . '}', (string)$value, $text);
        }
        return $text;
    }
}
