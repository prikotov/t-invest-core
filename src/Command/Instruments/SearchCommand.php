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
    name: 'instruments:search',
    description: 'Search instruments by name or ticker',
)]
final class SearchCommand extends Command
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
            ->addArgument('query', InputArgument::REQUIRED, 'Search query (name or ticker)')
            ->addOption('limit', 'l', InputOption::VALUE_OPTIONAL, 'Limit results', 20)
            ->addOption('format', 'f', InputOption::VALUE_OPTIONAL, 'Output format: table, json, csv, md', 'table');
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        /** @var string $query */
        $query = $input->getArgument('query');
        /** @var int $limit */
        $limit = (int)$input->getOption('limit');
        $format = $this->getFormat($input);

        // ранжированный поиск: точный тикер/ISIN → начало тикера → вхождение в имя
        $candidates = $this->instrumentsService->searchCandidates($query);

        if ($candidates === []) {
            $output->writeln('<comment>No instruments found</comment>');
            return Command::SUCCESS;
        }

        $candidates = array_slice($candidates, 0, $limit);

        if ($format !== 'table') {
            $rows = array_map(fn($candidate) => [
                $candidate->instrument->ticker,
                $candidate->instrument->instrumentType,
                $candidate->instrument->classCode,
                $candidate->instrument->apiTradeAvailableFlag ? 'yes' : 'no',
                $candidate->match,
            ], $candidates);

            return $this->outputFormat(
                $output,
                $format,
                ['Ticker', 'Type', 'Class', 'Tradeable', 'Match'],
                $rows,
                sprintf('Search results for "%s"', $query)
            );
        }

        foreach ($candidates as $candidate) {
            $instrument = $candidate->instrument;
            $output->writeln(sprintf(
                '<info>%-10s</info> %-15s [%s] %-10s %s',
                $instrument->ticker,
                $instrument->instrumentType,
                $instrument->classCode,
                $candidate->match,
                $instrument->apiTradeAvailableFlag ? 'tradeable' : ''
            ));
        }

        $output->writeln('');
        $output->writeln(sprintf(
            '<comment>Total: %d (showing %d)</comment>',
            count($this->instrumentsService->searchCandidates($query)),
            count($candidates),
        ));

        return Command::SUCCESS;
    }
}
