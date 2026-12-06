<?php

declare(strict_types=1);

namespace TInvest\Core\Component\TInvest\InstrumentsService\Dto;

use DateTimeImmutable;
use TInvest\Core\Component\TInvest\Shared\Dto\QuotationDto;

final readonly class ConsensusForecastDto
{
    public function __construct(
        public string $uid,
        public string $assetUid,
        public ?string $currency,
        public ?QuotationDto $bestTargetPrice,
        public ?QuotationDto $bestTargetLow,
        public ?QuotationDto $bestTargetHigh,
        public int $totalBuyRecommend,
        public int $totalHoldRecommend,
        public int $totalSellRecommend,
        public string $consensus,
        public ?\DateTimeImmutable $prognosisDate,
        public ?\DateTimeImmutable $createdAt,
    ) {
    }
}
