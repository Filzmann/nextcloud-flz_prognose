<?php

declare(strict_types=1);

namespace OCP
{
    interface IL10N
    {
        public function t(string $text, array $parameters = []): string;
    }
}

namespace OCP {
    interface IUser { public function getUID(): string; }
    interface IUserSession { public function getUser(): ?IUser; }
    interface IGroupManager { public function getUserGroupIds(IUser $user): array; }
}

namespace OCP\App {
    interface IAppManager { public function getEnabledApps(): array; }
}

namespace {
    require_once __DIR__ . '/bootstrap.php';

    use OCA\FlzPrognose\Service\OrganizationSnapshotGateway;
    use OCA\FlzPrognose\Service\PlanningAccessService;
    use function OCA\LocalBase\Tests\Support\assertSameValue;

    final class UserFake implements \OCP\IUser {
        public function __construct(private string $uid) {}
        public function getUID(): string { return $this->uid; }
    }

    final class SessionFake implements \OCP\IUserSession {
        public function __construct(private ?\OCP\IUser $user) {}
        public function getUser(): ?\OCP\IUser { return $this->user; }
    }

    final class GroupsFake implements \OCP\IGroupManager {
        public function __construct(private array $groups) {}
        public function getUserGroupIds(\OCP\IUser $user): array
        {
            return $user->getUID() === 'outside' ? [] : $this->groups;
        }
        public function isAdmin(string $uid): bool
        {
            return $uid === 'admin';
        }
    }

    final class OrgSnapshotFake extends OrganizationSnapshotGateway {
        public function __construct(private array $snapshot) {}
        public function snapshot(): array { return $this->snapshot; }
    }

    $available = ['status' => 'AVAILABLE', 'ebGroup' => 'EB', 'areaKeys' => ['b1']];

    // EB-Mitglied: Zugriff erlaubt
    $service = new PlanningAccessService(new SessionFake(new UserFake('planer-1')), new GroupsFake(['EB', 'team-a']), new OrgSnapshotFake($available));
    assertSameValue('planer-1', $service->assertPlanningRole(), 'Mitglied der Planungsrolle (EB) muss Zugriff erhalten.');

    $previewL10n = new class implements \OCP\IL10N
    {
        public function t(string $text, array $parameters = []): string
        {
            return $text;
        }
    };
    $preview = new \OCA\FlzPrognose\Service\SuiteViewProvider($service, new GroupsFake([]), $previewL10n);
    $target = new UserFake('planer-1');
    assertSameValue(false, $preview(new UserFake('outside'), true)['visible'], 'Keine Prognose ohne Planungsrolle.');
    assertSameValue(['Fehlbedarf (aggregiert)'], array_column($preview($target, true)['sections'], 'label'), 'EB erhält den Prognosebereich.');
    assertSameValue([], $preview($target, false)['sections'], 'Menüprüfung bleibt minimal.');
    assertSameValue('planer-1', $service->currentUid(), 'Die Session bleibt erhalten.');

    // Kein EB-Mitglied: verweigert
    $denied = new PlanningAccessService(new SessionFake(new UserFake('user-1')), new GroupsFake(['team-a']), new OrgSnapshotFake($available));
    $thrown = false;
    try { $denied->assertPlanningRole(); } catch (\DomainException) { $thrown = true; }
    assertSameValue(true, $thrown, 'Ohne Planungsrolle muss der Zugriff serverseitig verweigert werden.');

    // Nicht angemeldet: verweigert
    $anonymous = new PlanningAccessService(new SessionFake(null), new GroupsFake([]), new OrgSnapshotFake($available));
    $thrown = false;
    try { $anonymous->assertPlanningRole(); } catch (\DomainException) { $thrown = true; }
    assertSameValue(true, $thrown, 'Nicht angemeldete Aufrufe müssen verweigert werden.');

    // Organisation nicht verfügbar: fail-closed verweigert
    $noOrg = new PlanningAccessService(new SessionFake(new UserFake('planer-1')), new GroupsFake(['EB']), new OrgSnapshotFake(['status' => 'MISSING', 'ebGroup' => null, 'areaKeys' => []]));
    $thrown = false;
    try { $noOrg->assertPlanningRole(); } catch (\DomainException) { $thrown = true; }
    assertSameValue(true, $thrown, 'Ohne verfügbaren Organisations-Snapshot darf kein Zugriff gewährt werden (fail-closed).');
}
