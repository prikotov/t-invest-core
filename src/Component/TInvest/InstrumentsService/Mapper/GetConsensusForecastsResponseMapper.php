<?php

declare(strict_types=1);

namespace TInvest\Core\Component\TInvest\InstrumentsService\Mapper;

use DateTimeImmutable;
use TInvest\Core\Component\TInvest\InstrumentsService\Dto\ConsensusForecastDto;
use TInvest\Core\Component\TInvest\InstrumentsService\Dto\GetConsensusForecastsResponseDto;
use TInvest\Core\Component\TInvest\Shared\Factory\QuotationFactory;

final class GetConsensusForecastsResponseMapper
{
    public function __construct(
        private readonly QuotationFactory $quotationFactory,
    ) {
    }

    public function map(string $json): GetConsensusForecastsResponseDto
    {
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        $items = [];
        foreach ($data['items'] ?? [] as $item) {
            $prognosisDate = $item['prognosisDate'] ?? null;
            $createdAt = $item['createdAt'] ?? null;
            $items[] = new ConsensusForecastDto(
                uid: (string)($item['uid'] ?? ''),
                assetUid: (string)($item['assetUid'] ?? ''),
                currency: isset($item['currency']) ? (string)$item['currency'] : null,
                bestTargetPrice: $this->quotationFactory->create($item['bestTargetPrice'] ?? null),
                bestTargetLow: $this->quotationFactory->create($item['bestTargetLow'] ?? null),
                bestTargetHigh: $this->quotationFactory->create($item['bestTargetHigh'] ?? null),
                totalBuyRecommend: (int)($item['totalBuyRecommend'] ?? 0),
                totalHoldRecommend: (int)($item['totalHoldRecommend'] ?? 0),
                totalSellRecommend: (int)($item['totalSellRecommend'] ?? 0),
                consensus: (string)($item['consensus'] ?? 'CONSENSUS_UNSPECIFIED'),
                prognosisDate: $prognosisDate !== null ? new DateTimeImmutable($prognosisDate) : null,
                createdAt: $createdAt !== null ? new DateTimeImmutable($createdAt) : null,
            );
        }
        return new GetConsensusForecastsResponseDto($items);
    }
}
