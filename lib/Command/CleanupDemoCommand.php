<?php

declare(strict_types=1);

namespace OCA\FlzPrognose\Command;

use OCA\FlzPrognose\Service\PrognoseDemoPackService;
use OCP\IL10N;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/** Zweck: Räumt den sicheren Prognose-Demo-Pack vollständig wieder auf (app-eigene Demodaten und registrierte Demokonten). */
final class CleanupDemoCommand extends Command {
    public function __construct(private PrognoseDemoPackService $demoPack, private ?IL10N $l10n = null) { parent::__construct(); }

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string
    {
        return $this->l10n?->t($text) ?? $text;
    }
    protected function configure(): void { $this->setName('flz_prognose:demo:cleanup')->setDescription($this->t('Entfernt die synthetischen Demo-Kennzahlen und das Demokonto der Personalbedarfsprognose vollständig wieder.')); }
    protected function execute(InputInterface $input, OutputInterface $output): int {
        $result = $this->demoPack->cleanup();
        $output->writeln('<info>' . (string)(int)$result['deletedMetrics'] . ' ' . $this->t('Demo-Kennzahlen wurden entfernt.') . '</info>');
        $output->writeln((string)$result['deletedUsers'] . ' ' . $this->t('Demokonten und') . ' ' . (string)$result['deletedGroups'] . ' ' . $this->t('Demogruppen entfernt.'));
        return self::SUCCESS;
    }
}
