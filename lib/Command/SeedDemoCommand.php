<?php

declare(strict_types=1);

namespace OCA\FlzPrognose\Command;

use OCA\FlzPrognose\Service\PrognoseDemoPackService;
use OCP\IL10N;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/** Zweck: Stellt den sicheren Prognose-Demo-Pack für automatisierte Staging-Setups bereit. */
final class SeedDemoCommand extends Command {
    public function __construct(private PrognoseDemoPackService $demoPack, private ?IL10N $l10n = null) { parent::__construct(); }

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string
    {
        return $this->l10n?->t($text) ?? $text;
    }
    protected function configure(): void { $this->setName('flz_prognose:demo:seed')->setDescription($this->t('Erzeugt synthetische Demo-Kennzahlen und ein Demokonto für die Personalbedarfsprognose.')); }
    protected function execute(InputInterface $input, OutputInterface $output): int {
        $result = $this->demoPack->install();
        $output->writeln('<info>' . $result['metricRows'] . ' ' . $this->t('synthetische Demo-Kennzahlen wurden angelegt.') . '</info>');
        return self::SUCCESS;
    }
}
