<?php

declare(strict_types=1);

namespace TInvest\Core\Component\TInvest\InstrumentsService\Dto;

use DateTimeImmutable;

final readonly class GetBondCouponsRequestDto
{
    public function __construct(
        public string $instrumentId,
        public ?DateTimeImmutable $from = null,
        public ?DateTimeImmutable $to = null,
    ) {
    }
}
