<?php

declare(strict_types=1);

namespace TInvest\Core\Tests\Component\TInvest\InstrumentsService\Mapper;

use PHPUnit\Framework\TestCase;
use TInvest\Core\Component\TInvest\InstrumentsService\Mapper\GetConsensusForecastsResponseMapper;
use TInvest\Core\Component\TInvest\Shared\Factory\QuotationFactory;

final class GetConsensusForecastsResponseMapperTest extends TestCase
{
    public function testMapReturnsForecasts(): void
    {
        $json = (string)json_encode([
            'items' => [
                [
                    'uid' => 'b1',
                    'assetUid' => 'a1',
                    'createdAt' => '2026-12-01T10:00:00Z',
                    'bestTargetPrice' => ['units' => '350', 'nano' => 0],
                    'bestTargetLow' => ['units' => '300', 'nano' => 0],
                    'bestTargetHigh' => ['units' => '400', 'nano' => 500000000],
                    'totalBuyRecommend' => 12,
                    'totalHoldRecommend' => 3,
                    'totalSellRecommend' => 1,
                    'currency' => 'RUB',
                    'consensus' => 'CONSENSUS_BUY',
                    'prognosisDate' => '2026-11-20T00:00:00Z',
                ],
            ],
            'page' => ['page' => 0, 'pageSize' => 50, 'totalItems' => 1],
        ]);
        $response = (new GetConsensusForecastsResponseMapper(new QuotationFactory()))->map($json);
        self::assertCount(1, $response->items);
        $item = $response->items[0];
        self::assertSame('a1', $item->assetUid);
        self::assertSame(350.0, $item->bestTargetPrice?->value);
        self::assertSame(400.5, $item->bestTargetHigh?->value);
        self::assertSame(12, $item->totalBuyRecommend);
        self::assertSame('CONSENSUS_BUY', $item->consensus);
        self::assertSame('2026-11-20', $item->prognosisDate?->format('Y-m-d'));
    }

    public function testMapReturnsEmptyList(): void
    {
        $response = (new GetConsensusForecastsResponseMapper(new QuotationFactory()))->map('{}');
        self::assertSame([], $response->items);
    }
}
