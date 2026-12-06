<?php

declare(strict_types=1);

namespace TInvest\Core\Component\TInvest\InstrumentsService\Dto;

final readonly class InstrumentShortDto
{
    public function __construct(
        public string $ticker,
        public string $uid,
        public string $instrumentType,
        public string $classCode,
        public bool $apiTradeAvailableFlag,
        public ?string $figi = null,
        public ?string $isin = null,
        public ?string $name = null,
        public ?int $lot = null,
        public ?string $currency = null,
        public ?string $assetUid = null,
        public bool $forQualInvestorFlag = false,
    ) {
    }
}
