<?php

declare(strict_types=1);

namespace TInvest\Core\Command\Instruments;

use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use TInvest\Core\Helper\OutputFormatTrait;
use TInvest\Core\Service\Instruments\InstrumentsServiceInterface;

#[AsCommand(
    name: 'instruments:consensus',
    description: 'Analyst consensus for an asset (GetConsensusForecasts: targets, buy/hold/sell)',
)]
final class ConsensusCommand extends Command
{
    use OutputFormatTrait;

    public function __construct(
        private readonly InstrumentsServiceInterface $instrumentsService,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $this
            ->addArgument('ticker', InputArgument::REQUIRED, 'Instrument ticker')
            ->addOption('format', 'f', InputOption::VALUE_OPTIONAL, 'Output format: table, json, csv, md', 'table');
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $ticker = (string)$input->getArgument('ticker');
        $consensus = $this->instrumentsService->getConsensus($ticker);
        if ($consensus === null) {
            $output->writeln(sprintf(
                '<comment>No consensus for %s: ticker not found or asset is outside the consensus list (%s)</comment>',
                $ticker,
                'coverage is partial',
            ));
            return Command::SUCCESS;
        }
        $row = [[
            $consensus->ticker,
            str_replace('CONSENSUS_', '', $consensus->consensus),
            (string)$consensus->buy,
            (string)$consensus->hold,
            (string)$consensus->sell,
            (string)$consensus->total,
            $consensus->bestTargetLow !== null ? number_format($consensus->bestTargetLow, 2) : '',
            $consensus->bestTargetPrice !== null ? number_format($consensus->bestTargetPrice, 2) : '',
            $consensus->bestTargetHigh !== null ? number_format($consensus->bestTargetHigh, 2) : '',
            $consensus->currency,
            $consensus->prognosisDate?->format('Y-m-d') ?? '',
        ]];

        return $this->outputFormat(
            $output,
            $this->getFormat($input),
            ['Ticker', 'Consensus', 'Buy', 'Hold', 'Sell', 'Total', 'Target low', 'Target', 'Target high', 'Currency', 'Prognosis'],
            $row,
            sprintf('Consensus for %s', $consensus->ticker),
        );
    }
}
