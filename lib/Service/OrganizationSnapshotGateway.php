<?php

declare(strict_types=1);

namespace OCA\FlzPrognose\Service;

use OCP\App\IAppManager;
use OCP\Server;
use Throwable;

/**
 * Read-only Gateway zum kanonischen Organisations-Snapshot (flz_organization PublicApi V1).
 * Fail-closed: ohne aktivierten, kompatiblen Provider ist der Status MISSING/INCOMPATIBLE
 * und es werden keine Rechte oder Daten abgeleitet.
 */
class OrganizationSnapshotGateway {
    public function __construct(private IAppManager $apps) {}

    /**
     * @return array{status:string, ebGroup:?string, areaKeys:list<string>}
     */
    public function snapshot(): array {
        if (!in_array('flz_organization', $this->apps->getEnabledApps(), true)) {
            return ['status' => 'MISSING', 'ebGroup' => null, 'areaKeys' => []];
        }
        try {
            $contract = 'OCA\\FlzOrganization\\PublicApi\\V1\\Contract';
            $serviceClass = 'OCA\\FlzOrganization\\PublicApi\\V1\\OrganizationSnapshotService';
            if (!class_exists($contract) || !method_exists($contract, 'supports') || !($contract)::supports('1.0') || !class_exists($serviceClass)) {
                return ['status' => 'INCOMPATIBLE', 'ebGroup' => null, 'areaKeys' => []];
            }
            $snapshot = Server::get($serviceClass)->snapshot();
            if ($snapshot->contractVersion() !== '1.0' || !$snapshot->isValid()) {
                return ['status' => 'INVALID', 'ebGroup' => null, 'areaKeys' => []];
            }
            $areaKeys = array_values(array_unique(array_map('strval', array_keys($snapshot->areas()))));

            return ['status' => 'AVAILABLE', 'ebGroup' => $snapshot->roleGroupId('eb'), 'areaKeys' => $areaKeys];
        } catch (Throwable) {
            return ['status' => 'UNAVAILABLE', 'ebGroup' => null, 'areaKeys' => []];
        }
    }
}
