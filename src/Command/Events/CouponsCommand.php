<?php

declare(strict_types=1);

namespace TInvest\Core\Command\Events;

use DateTimeImmutable;
use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use TInvest\Core\Helper\OutputFormatTrait;
use TInvest\Core\Service\Instruments\InstrumentsServiceInterface;
use TInvest\Core\Service\TickerResolver\TickerResolverInterface;

#[AsCommand(
    name: 'events:coupons',
    description: 'Get bond coupons (GetBondCoupons: date, number, fix date, payment)',
)]
final class CouponsCommand extends Command
{
    use OutputFormatTrait;

    public function __construct(
        private readonly InstrumentsServiceInterface $instrumentsService,
        private readonly TickerResolverInterface $tickerResolver,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $this
            ->addOption('ticker', 't', InputOption::VALUE_REQUIRED, 'Bond ticker')
            ->addOption('figi', null, InputOption::VALUE_REQUIRED, 'Bond FIGI')
            ->addOption('from', null, InputOption::VALUE_OPTIONAL, 'From date (YYYY-MM-DD)')
            ->addOption('to', null, InputOption::VALUE_OPTIONAL, 'To date (YYYY-MM-DD)')
            ->addOption('format', 'f', InputOption::VALUE_OPTIONAL, 'Output format: table, json, csv, md', 'table');
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $ticker = $input->getOption('ticker');
        $figi = $input->getOption('figi');
        $ticker = is_string($ticker) && $ticker !== '' ? $ticker : null;
        $figi = is_string($figi) && $figi !== '' ? $figi : null;
        if ($ticker === null && $figi !== null) {
            $ticker = $this->tickerResolver->resolveFigiToTicker($figi);
        }
        if ($ticker === null) {
            $output->writeln('<error>--ticker or --figi is required</error>');
            return Command::FAILURE;
        }
        $from = $input->getOption('from');
        $to = $input->getOption('to');
        $coupons = $this->instrumentsService->getBondCoupons(
            $ticker,
            is_string($from) && $from !== '' ? new DateTimeImmutable($from) : null,
            is_string($to) && $to !== '' ? new DateTimeImmutable($to) : null,
        );
        if ($coupons === []) {
            $output->writeln(sprintf('<comment>No coupons found for %s</comment>', $ticker));
            return Command::SUCCESS;
        }
        $rows = array_map(static fn($coupon): array => [
            $coupon->couponDate?->format('Y-m-d') ?? 'TBD',
            $coupon->couponNumber !== null ? (string)$coupon->couponNumber : '',
            $coupon->fixDate?->format('Y-m-d') ?? '',
            $coupon->payOneBond !== null ? number_format($coupon->payOneBond, 2) : '',
            $coupon->currency ?? '',
            str_replace('COUPON_TYPE_', '', $coupon->couponType),
            $coupon->couponPeriod !== null ? (string)$coupon->couponPeriod : '',
        ], $coupons);

        return $this->outputFormat(
            $output,
            $this->getFormat($input),
            ['Date', '#', 'Fix date', 'Payment', 'Currency', 'Type', 'Period'],
            $rows,
            sprintf('Bond coupons for %s', $ticker),
        );
    }
}
