<?php

declare(strict_types=1);

namespace TInvest\Core\Component\TInvest\MarketDataService\Dto;

use DateTimeImmutable;
use TInvest\Core\Component\TInvest\Shared\Dto\QuotationDto;

final readonly class LastPriceDto
{
    public function __construct(
        public readonly string $figi,
        /** Цена отсутствует у инструментов без сделок — не ошибка, а «нет цены» */
        public readonly ?QuotationDto $price,
        public readonly ?DateTimeImmutable $time,
        public readonly ?string $ticker,
        public readonly ?string $classCode,
        public readonly string $instrumentUid,
    ) {
    }
}
