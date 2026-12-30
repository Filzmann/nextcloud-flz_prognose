<?php

declare(strict_types=1);

namespace OCA\FlzPrognose\Service;

use DomainException;
use OCP\IGroupManager;
use OCP\IUserSession;

/**
 * Serverseitige Berechtigungsprüfung für die Prognose: nur Mitglieder der
 * Planungsrolle (EB-Gruppe der Organisation) erhalten lesenden Zugriff.
 * Navigation oder UI-Sichtbarkeit erteilen niemals Rechte.
 */
class PlanningAccessService {
    public function __construct(
        private IUserSession $session,
        private IGroupManager $groups,
        private OrganizationSnapshotGateway $organization,
    ) {}

    public function currentUid(): string {
        $user = $this->session->getUser();
        if ($user === null) throw new DomainException('Nicht angemeldet.');

        return (string)$user->getUID();
    }

    /** @throws DomainException wenn nicht angemeldet oder ohne Planungsrolle */
    public function assertPlanningRole(): string {
        $user = $this->session->getUser();
        if ($user === null) throw new DomainException('Nicht angemeldet.');
        if (!$this->hasPlanningRole($user))
        {
            throw new DomainException('Diese Funktion erfordert die Planungsrolle (EB).');
        }
        return $user->getUID();
    }

    public function hasPlanningRole(\OCP\IUser $user): bool
    {
        $snapshot = $this->organization->snapshot();
        $ebGroup = $snapshot['ebGroup'];
        if (($snapshot['status'] ?? null) !== 'AVAILABLE' || $ebGroup === null || $ebGroup === '') {
            throw new DomainException('Die Organisationsdefinition ist nicht verfügbar; Prognose nicht freigegeben.');
        }
        return in_array($ebGroup, $this->groups->getUserGroupIds($user), true);
    }
}
