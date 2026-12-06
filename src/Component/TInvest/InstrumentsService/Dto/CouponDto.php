<?php

declare(strict_types=1);

namespace TInvest\Core\Component\TInvest\InstrumentsService\Dto;

use DateTimeImmutable;
use TInvest\Core\Component\TInvest\Shared\Dto\MoneyDto;

final readonly class CouponDto
{
    public function __construct(
        public string $figi,
        public ?DateTimeImmutable $couponDate,
        public ?int $couponNumber,
        public ?DateTimeImmutable $fixDate,
        public ?MoneyDto $payOneBond,
        public string $couponType,
        public ?int $couponPeriod,
    ) {
    }
}
