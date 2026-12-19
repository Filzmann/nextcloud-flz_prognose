<?php

declare(strict_types=1);

namespace OCP {
    if (!interface_exists(IAppConfig::class, false)) {
        interface IAppConfig {
            public function getValueString(string $app, string $key, string $default = ''): string;
            public function setValueString(string $app, string $key, string $value): void;
            public function deleteKey(string $app, string $key): void;
            public function getValueBool(string $app, string $key, bool $default = false): bool;
            public function setValueBool(string $app, string $key, bool $value): void;
        }
    }
    if (!interface_exists(IUser::class, false)) {
        interface IUser {
            public function getUID(): string;
            public function getBackendClassName(): string;
            public function canChangePassword(): bool;
            public function canChangeDisplayName(): bool;
            public function setPassword(string $password): bool;
            public function setDisplayName(string $displayName): void;
            public function delete(): bool;
        }
    }
    if (!interface_exists(IUserManager::class, false)) {
        interface IUserManager {
            public function get(string $userId): ?IUser;
            public function createUser(string $uid, string $password): ?IUser;
        }
    }
    if (!interface_exists(IGroup::class, false)) {
        interface IGroup {
            public function getGID(): string;
            public function canAddUser(): bool;
            public function canRemoveUser(): bool;
            public function addUser(IUser $user): void;
            public function removeUser(IUser $user): void;
            public function inGroup(IUser $user): bool;
            public function getUsers(): array;
            public function delete(): bool;
        }
    }
    if (!interface_exists(IGroupManager::class, false)) {
        interface IGroupManager {
            public function get(string $gid): ?IGroup;
            public function createGroup(string $gid): ?IGroup;
        }
    }
}

namespace OCA\FlzPrognose\AppInfo {
    if (!class_exists(Application::class, false)) {
        final class Application { public const APP_ID = 'flz_prognose'; }
    }
}

namespace {
    require_once dirname(__DIR__) . '/bootstrap.php';

    use OCA\FlzPrognose\Service\PrognoseDemoPackService;
    use OCA\FlzPrognose\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
    use OCA\FlzPrognose\Vendor\Filzmann\Shared\Service\DemoAccountProvisioningService;
    use OCP\IAppConfig;
    use OCP\IGroup;
    use OCP\IGroupManager;
    use OCP\IUser;
    use OCP\IUserManager;

    final class FakeAppConfig implements IAppConfig {
        /** @var array<string, array<string, mixed>> */
        public array $values = [];
        public function getValueString(string $app, string $key, string $default = ''): string {
            return (string)($this->values[$app][$key] ?? $default);
        }
        public function setValueString(string $app, string $key, string $value): void {
            $this->values[$app][$key] = $value;
        }
        public function deleteKey(string $app, string $key): void {
            unset($this->values[$app][$key]);
        }
        public function getValueBool(string $app, string $key, bool $default = false): bool {
            return (bool)($this->values[$app][$key] ?? $default);
        }
        public function setValueBool(string $app, string $key, bool $value): void {
            $this->values[$app][$key] = $value;
        }
    }

    final class FakeUser implements IUser {
        public bool $deleted = false;
        public function __construct(public string $uid) {}
        public function getUID(): string { return $this->uid; }
        public function getBackendClassName(): string { return 'Database'; }
        public function canChangePassword(): bool { return true; }
        public function canChangeDisplayName(): bool { return true; }
        public function setPassword(string $password): bool { return true; }
        public function setDisplayName(string $displayName): void {}
        public function delete(): bool { $this->deleted = true; return true; }
    }

    final class FakeUserManager implements IUserManager {
        /** @var array<string, FakeUser> */
        public array $users = [];
        public function get(string $userId): ?IUser {
            $user = $this->users[$userId] ?? null;
            return $user === null || $user->deleted ? null : $user;
        }
        public function createUser(string $uid, string $password): ?IUser {
            $user = new FakeUser($uid);
            $this->users[$uid] = $user;
            return $user;
        }
    }

    final class FakeGroup implements IGroup {
        /** @var array<string, IUser> */
        public array $members = [];
        public bool $deleted = false;
        public function __construct(public string $gid) {}
        public function getGID(): string { return $this->gid; }
        public function canAddUser(): bool { return true; }
        public function canRemoveUser(): bool { return true; }
        public function addUser(IUser $user): void { $this->members[$user->getUID()] = $user; }
        public function removeUser(IUser $user): void { unset($this->members[$user->getUID()]); }
        public function inGroup(IUser $user): bool { return isset($this->members[$user->getUID()]); }
        public function getUsers(): array { return array_values($this->members); }
        public function delete(): bool { $this->deleted = true; return true; }
    }

    final class FakeGroupManager implements IGroupManager {
        /** @var array<string, FakeGroup> */
        public array $groups = [];
        public function get(string $gid): ?IGroup {
            $group = $this->groups[$gid] ?? null;
            return $group === null || $group->deleted ? null : $group;
        }
        public function createGroup(string $gid): ?IGroup {
            $group = new FakeGroup($gid);
            $this->groups[$gid] = $group;
            return $group;
        }
    }

    $config = new FakeAppConfig();
    $users = new FakeUserManager();
    $groups = new FakeGroupManager();
    // Fremde Daten, die der Demo-Pack niemals anrühren darf.
    $foreignUser = $users->createUser('real-user', 'secret');
    $foreignGroup = $groups->createGroup('fremde-gruppe');
    $foreignGroup->addUser($foreignUser);
    // Fremder AppConfig-Eintrag einer anderen App.
    $config->setValueString('flz_other_app', 'demo_metrics', 'fremd');

    $pack = new PrognoseDemoPackService(
        new DemoAccountProvisioningService($users, $groups, $config),
        $config,
    );

    if (!$pack instanceof DemoContentPackInterface) {
        throw new RuntimeException('PrognoseDemoPackService muss den gemeinsamen Demo-Content-Vertrag V1 implementieren.');
    }
    if ($pack->packId() !== 'flz-prognose-demo') {
        throw new RuntimeException('Die Pack-ID muss stabil "flz-prognose-demo" sein.');
    }
    if ($pack->isActive()) {
        throw new RuntimeException('Ohne Installation darf der Demo-Content nicht aktiv gemeldet werden.');
    }

    $pack->setActive(true);
    if (!$pack->isActive() || $config->getValueBool('flz_prognose', 'demo_content_active', false) !== true) {
        throw new RuntimeException('setActive(true) muss den app-eigenen AppConfig-Status setzen.');
    }
    $pack->setActive(false);
    if ($pack->isActive()) {
        throw new RuntimeException('setActive(false) muss den app-eigenen AppConfig-Status zurücksetzen.');
    }

    $installed = $pack->install();
    if (($installed['accounts']['createdUsers'] ?? 0) < 1) {
        throw new RuntimeException('install() muss mindestens ein Demokonto provisionieren.');
    }
    if (($installed['metricRows'] ?? 0) < 1) {
        throw new RuntimeException('install() muss synthetische Demo-Kennzahlen anlegen.');
    }
    if ($users->get('flz-demo-prognose-eb') === null) {
        throw new RuntimeException('Demokonto flz-demo-prognose-eb fehlt nach der Installation.');
    }
    $rawMetrics = $config->getValueString('flz_prognose', 'demo_metrics', '');
    if ($rawMetrics === '') {
        throw new RuntimeException('Nach install() muessen die synthetischen Demo-Kennzahlen im app-eigenen AppConfig liegen.');
    }
    $metrics = json_decode($rawMetrics, true);
    if (!is_array($metrics) || count($metrics) < 1) {
        throw new RuntimeException('Die Demo-Kennzahlen müssen als JSON-Array abgelegt sein.');
    }
    foreach ($metrics as $row) {
        // Zukunftsplan-Regel: rein synthetische Beispiel-Kennzahlen ohne Personenbezug,
        // Mindestgruppengröße k >= 5 wie im echten Aggregat, keine Scores/Rankings/Diagnosen.
        if (!str_starts_with((string)($row['teamCode'] ?? ''), 'DEMO-')) {
            throw new RuntimeException('Demo-Kennzahlen müssen synthetische DEMO-Teams ohne Personenbezug verwenden.');
        }
        if (($row['members'] ?? 0) < 5) {
            throw new RuntimeException('Demo-Kennzahlen müssen die Mindestgruppengröße k >= 5 einhalten.');
        }
        foreach (['members', 'plannedShifts', 'reportedDays', 'gap'] as $numeric) {
            if (!isset($row[$numeric]) || !is_int($row[$numeric])) {
                throw new RuntimeException("Demo-Kennzahl {$numeric} fehlt oder ist nicht numerisch.");
            }
        }
        foreach (['score', 'ranking', 'diagnose', 'ausfall'] as $forbidden) {
            if (stripos($rawMetrics, $forbidden) !== false) {
                throw new RuntimeException("Demo-Kennzahlen duerfen keine verbotenen Inhalte ({$forbidden}) enthalten.");
            }
        }
    }
    if (!$pack->isActive()) {
        throw new RuntimeException('Nach install() muss der Demo-Content aktiv gemeldet werden.');
    }

    // Erneute Installation ist idempotent: kein weiteres Demokonto wird angelegt.
    $reinstalled = $pack->install();
    if (($reinstalled['accounts']['createdUsers'] ?? 1) !== 0 || ($reinstalled['accounts']['reusedUsers'] ?? 0) < 1) {
        throw new RuntimeException('Eine wiederholte install() muss bestehende Demokonten wiederverwenden.');
    }

    $cleaned = $pack->cleanup();
    if (($cleaned['deletedUsers'] ?? 0) !== 1) {
        throw new RuntimeException('cleanup() muss das Demokonto entfernen.');
    }
    if ($users->get('flz-demo-prognose-eb') !== null) {
        throw new RuntimeException('Demokonto flz-demo-prognose-eb wurde nicht entfernt.');
    }
    if ($config->getValueString('flz_prognose', 'demo_metrics', '') !== '') {
        throw new RuntimeException('Nach cleanup() duerfen keine Demo-Kennzahlen mehr im app-eigenen AppConfig liegen.');
    }
    if ($users->get('real-user') === null || $foreignUser->deleted) {
        throw new RuntimeException('Fremde Konten duerfen durch das Cleanup niemals entfernt werden.');
    }
    if ($groups->get('fremde-gruppe') === null || $foreignGroup->deleted || !$foreignGroup->inGroup($foreignUser)) {
        throw new RuntimeException('Fremde Gruppen duerfen durch das Cleanup niemals entfernt oder geleert werden.');
    }
    if ($config->getValueString('flz_other_app', 'demo_metrics', '') !== 'fremd') {
        throw new RuntimeException('Fremde AppConfig-Daten duerfen durch das Cleanup niemals entfernt werden.');
    }
    if ($pack->isActive()) {
        throw new RuntimeException('Nach cleanup() darf der Demo-Content nicht mehr aktiv gemeldet werden.');
    }

    $again = $pack->cleanup();
    if (($again['deletedUsers'] ?? 1) !== 0) {
        throw new RuntimeException('Ein wiederholtes cleanup() muss idempotent sein und nichts weiter entfernen.');
    }
    if ($users->get('real-user') === null || $groups->get('fremde-gruppe') === null || $config->getValueString('flz_other_app', 'demo_metrics', '') !== 'fremd') {
        throw new RuntimeException('Auch das idempotente Cleanup darf Fremddaten nicht beruehren.');
    }

    echo 'FlzPrognose demo pack service tests passed' . PHP_EOL;
}
