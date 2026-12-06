<?php

declare(strict_types=1);

namespace TInvest\Core\Service\Instruments\Dto;

use DateTimeImmutable;

final readonly class ConsensusViewDto
{
    public function __construct(
        public readonly string $ticker,
        public readonly string $assetUid,
        public readonly string $currency,
        public readonly ?float $bestTargetPrice,
        public readonly ?float $bestTargetLow,
        public readonly ?float $bestTargetHigh,
        public readonly int $buy,
        public readonly int $hold,
        public readonly int $sell,
        public readonly int $total,
        public readonly string $consensus,
        public readonly ?DateTimeImmutable $prognosisDate,
        public readonly ?DateTimeImmutable $createdAt,
    ) {
    }
}
