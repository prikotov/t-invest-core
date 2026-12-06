<?php

declare(strict_types=1);

namespace TInvest\Core\Tests\Component\TInvest\MarketDataService\Mapper;

use PHPUnit\Framework\TestCase;
use TInvest\Core\Component\TInvest\MarketDataService\Mapper\LastPriceMapper;
use TInvest\Core\Component\TInvest\Shared\Factory\QuotationFactory;
use UnexpectedValueException;

final class LastPriceMapperTest extends TestCase
{
    private LastPriceMapper $mapper;

    protected function setUp(): void
    {
        $this->mapper = new LastPriceMapper(new QuotationFactory());
    }

    public function testMapEmptyLastPrices(): void
    {
        $result = $this->mapper->map(['lastPrices' => []]);

        $this->assertSame([], $result->lastPrices);
    }

    public function testMapMissingLastPricesThrows(): void
    {
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('lastPrices');

        $this->mapper->map([]);
    }

    public function testMapLastPricesOfWrongTypeThrows(): void
    {
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('lastPrices');

        $this->mapper->map(['lastPrices' => 'broken']);
    }

    public function testMapLastPricesItemOfWrongTypeThrows(): void
    {
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('lastPrices');

        $this->mapper->map(['lastPrices' => ['broken']]);
    }

    public function testMapLastPricesObjectWithKeysThrows(): void
    {
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('object given');

        $this->mapper->map([
            'lastPrices' => [
                'BBG000000001' => [
                    'figi' => 'BBG000000001',
                    'price' => ['units' => '100', 'nano' => 0],
                    'instrumentUid' => 'instrument-1',
                ],
            ],
        ]);
    }

    public function testMapLastPrices(): void
    {
        $data = [
            'lastPrices' => [
                [
                    'figi' => 'BBG000000001',
                    'price' => ['units' => '100', 'nano' => 500000000],
                    'time' => '2024-01-15T10:00:00Z',
                    'ticker' => 'SBER',
                    'classCode' => 'TQBR',
                    'instrumentUid' => 'instrument-1',
                ],
            ],
        ];

        $result = $this->mapper->map($data);

        $this->assertCount(1, $result->lastPrices);
        $lastPrice = $result->lastPrices[0];
        $this->assertSame('BBG000000001', $lastPrice->figi);
        $this->assertSame(100.5, $lastPrice->price->value);
        $this->assertSame('SBER', $lastPrice->ticker);
        $this->assertSame('TQBR', $lastPrice->classCode);
        $this->assertSame('instrument-1', $lastPrice->instrumentUid);
    }

    public function testMapMultipleLastPrices(): void
    {
        $data = [
            'lastPrices' => [
                [
                    'figi' => 'BBG000000001',
                    'price' => ['units' => '100', 'nano' => 0],
                    'instrumentUid' => 'instrument-1',
                ],
                [
                    'figi' => 'BBG000000002',
                    'price' => ['units' => '200', 'nano' => 0],
                    'instrumentUid' => 'instrument-2',
                ],
            ],
        ];

        $result = $this->mapper->map($data);

        $this->assertCount(2, $result->lastPrices);
    }

    public function testMapKeepsInstrumentWithoutPrice(): void
    {
        $result = (new LastPriceMapper(new QuotationFactory()))->map(['lastPrices' => [
            ['figi' => 'BBG004730N88', 'price' => ['units' => '100', 'nano' => 0], 'instrumentUid' => 'u1'],
            ['instrumentUid' => 'u2'],
        ]]);
        self::assertCount(2, $result->lastPrices);
        self::assertSame(100.0, $result->lastPrices[0]->price?->value);
        self::assertNull($result->lastPrices[1]->price);
    }
}
