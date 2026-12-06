<?php

declare(strict_types=1);

namespace TInvest\Core\Component\TInvest\OperationsService\Dto;

use Iterator;
use TInvest\Core\Component\TInvest\Shared\Dto\MoneyDto;
use TInvest\Core\Component\TInvest\Shared\Dto\PercentDto;

final readonly class PortfolioDto
{
    /**
     * @param MoneyDto|null $totalAmountShares
     * @param MoneyDto|null $totalAmountBonds
     * @param MoneyDto|null $totalAmountEtf
     * @param MoneyDto|null $totalAmountCurrencies
     * @param MoneyDto|null $totalAmountFutures
     * @param PercentDto $expectedYield
     * @param MoneyDto|null $totalAmountPortfolio
     * @param Iterator<PortfolioPositionDto> $positions ленивый валидирующий итератор:
     *   DTO строится при итерации, ошибка маппинга одной позиции не скрывает предыдущие
     * @param MoneyDto|null $dailyYield доходность за день (MoneyValue)
     * @param float|null $dailyYieldRelative относительная доходность за день (Quotation)
     */
    public function __construct(
        public readonly ?MoneyDto $totalAmountShares,
        public readonly ?MoneyDto $totalAmountBonds,
        public readonly ?MoneyDto $totalAmountEtf,
        public readonly ?MoneyDto $totalAmountCurrencies,
        public readonly ?MoneyDto $totalAmountFutures,
        public readonly PercentDto $expectedYield,
        public readonly ?MoneyDto $totalAmountPortfolio,
        public readonly Iterator $positions,
        public readonly ?MoneyDto $dailyYield = null,
        public readonly ?float $dailyYieldRelative = null,
    ) {
    }
}
