<?php

declare(strict_types=1);

namespace TInvest\Core\Service\Instruments\Dto;

use DateTimeImmutable;

final readonly class CouponViewDto
{
    public function __construct(
        public readonly string $ticker,
        public readonly ?DateTimeImmutable $couponDate,
        public readonly ?int $couponNumber,
        public readonly ?DateTimeImmutable $fixDate,
        public readonly ?float $payOneBond,
        public readonly ?string $currency,
        public readonly string $couponType,
        public readonly ?int $couponPeriod,
    ) {
    }
}
