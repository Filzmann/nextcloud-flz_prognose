<?php

declare(strict_types=1);

namespace OCA\FlzPrognose\Service;

use DateTimeZone;
use OCP\IConfig;

/**
 * Fachliche Zeitzone der Instanz: die in den Nextcloud-Systemeinstellungen
 * hinterlegte Zeitzone (config.php `timezone`), nie Browser-lokal und nie
 * app-lokal hartkodiert. Leerer oder ungültiger Wert fällt kontrolliert auf UTC
 * zurück (Plattformvertrag, siehe Parent docs/architecture.md).
 */
class InstanceTimezone {
    private DateTimeZone $zone;

    public function __construct(IConfig $config) {
        $name = trim($config->getSystemValueString('timezone', 'UTC'));
        try {
            $this->zone = new DateTimeZone($name !== '' ? $name : 'UTC');
        } catch (\Throwable) {
            $this->zone = new DateTimeZone('UTC');
        }
    }

    public function zone(): DateTimeZone {
        return $this->zone;
    }

    public function name(): string {
        return $this->zone->getName();
    }
}
