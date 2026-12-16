<?php

declare(strict_types=1);

namespace TInvest\Core\Tests\Component\TInvest\InstrumentsService\Mapper;

use PHPUnit\Framework\TestCase;
use TInvest\Core\Component\TInvest\InstrumentsService\Mapper\GetInstrumentByResponseMapper;
use TInvest\Core\Component\TInvest\Shared\Factory\QuantityFactory;

final class GetInstrumentByResponseMapperTest extends TestCase
{
    public function testMapReturnsInstrumentDto(): void
    {
        $json = json_encode([
            'instrument' => [
                'figi' => 'BBG000000001',
                'ticker' => 'AAPL',
                'classCode' => 'SPBXM',
                'isin' => 'US0378331005',
                'lot' => 1,
                'currency' => 'USD',
                'klong' => ['units' => '0', 'nano' => 0],
                'kshort' => ['units' => '0', 'nano' => 0],
                'dlong' => ['units' => '0', 'nano' => 0],
                'dshort' => ['units' => '0', 'nano' => 0],
                'dlongMin' => ['units' => '0', 'nano' => 0],
                'dshortMin' => ['units' => '0', 'nano' => 0],
                'shortEnabledFlag' => true,
                'name' => 'Apple Inc.',
                'exchange' => 'SPB',
                'countryOfRisk' => 'US',
                'countryOfRiskName' => 'United States',
                'instrumentType' => 'share',
                'tradingStatus' => 'SECURITY_TRADING_STATUS_NORMAL_TRADING',
                'otcFlag' => false,
                'buyAvailableFlag' => true,
                'sellAvailableFlag' => true,
                'minPriceIncrement' => ['units' => '0', 'nano' => 10000000],
                'apiTradeAvailableFlag' => true,
                'uid' => 'a5f5f5e0-5c5f-4b5f-8c5f-5f5f5f5f5f5f',
                'realExchange' => 'REAL_EXCHANGE_SPB',
                'positionUid' => 'pos-uid-1',
                'forIisFlag' => false,
                'forQualInvestorFlag' => false,
                'weekendFlag' => false,
                'blockedTcaFlag' => false,
                'instrumentKind' => 'INSTRUMENT_KIND_SHARE',
                'first1minCandleDate' => '2020-01-01T00:00:00Z',
                'first1dayCandleDate' => '2020-01-01T00:00:00Z',
            ],
        ]);

        $mapper = new GetInstrumentByResponseMapper(new QuantityFactory());
        $instrument = $mapper->map($json);

        $this->assertSame('BBG000000001', $instrument->figi);
        $this->assertSame('AAPL', $instrument->ticker);
        $this->assertSame('SPBXM', $instrument->classCode);
        $this->assertSame('US0378331005', $instrument->isin);
        $this->assertSame(1, $instrument->lot);
        $this->assertSame('USD', $instrument->currency);
        $this->assertSame('Apple Inc.', $instrument->name);
        $this->assertSame('SPB', $instrument->exchange);
        $this->assertSame('US', $instrument->countryOfRisk);
        $this->assertSame('SECURITY_TRADING_STATUS_NORMAL_TRADING', $instrument->tradingStatus);
        $this->assertTrue($instrument->shortEnabledFlag);
        $this->assertTrue($instrument->buyAvailableFlag);
        $this->assertTrue($instrument->sellAvailableFlag);
        $this->assertSame(0.01, $instrument->minPriceIncrement->value);
        $this->assertNotNull($instrument->first1minCandleDate);
        $this->assertNotNull($instrument->first1dayCandleDate);
    }

    public function testMapWithoutMinPriceIncrementReturnsNull(): void
    {
        // Паритет легаси (isset → null): поле отсутствует у части реальных
        // инструментов — подстановка нуля запрещена.
        $json = json_encode([
            'instrument' => [
                'figi' => 'BBG000000002',
                'ticker' => 'MOEXCN',
                'classCode' => 'SNDX',
                'isin' => '',
                'lot' => 1,
                'currency' => 'RUB',
                'klong' => ['units' => '0', 'nano' => 0],
                'kshort' => ['units' => '0', 'nano' => 0],
                'dlong' => ['units' => '0', 'nano' => 0],
                'dshort' => ['units' => '0', 'nano' => 0],
                'dlongMin' => ['units' => '0', 'nano' => 0],
                'dshortMin' => ['units' => '0', 'nano' => 0],
                'shortEnabledFlag' => false,
                'name' => 'Индекс MOEX CN',
                'exchange' => 'MOEX',
                'countryOfRisk' => 'RU',
                'countryOfRiskName' => 'Россия',
                'instrumentType' => 'index',
                'tradingStatus' => 'SECURITY_TRADING_STATUS_NOT_AVAILABLE_FOR_TRADING',
                'otcFlag' => false,
                'buyAvailableFlag' => false,
                'sellAvailableFlag' => false,
                'apiTradeAvailableFlag' => false,
                'uid' => '7ad47d78-8e53-4b52-a2ef-c0b7ab580850',
                'realExchange' => 'REAL_EXCHANGE_MOEX',
                'positionUid' => 'pos-uid-2',
                'forIisFlag' => false,
                'forQualInvestorFlag' => false,
                'weekendFlag' => false,
                'blockedTcaFlag' => false,
                'instrumentKind' => 'INSTRUMENT_KIND_INDEX',
                'first1minCandleDate' => '2020-01-01T00:00:00Z',
                'first1dayCandleDate' => '2020-01-01T00:00:00Z',
            ],
        ]);

        $mapper = new GetInstrumentByResponseMapper(new QuantityFactory());
        $instrument = $mapper->map($json);

        $this->assertNull($instrument->minPriceIncrement);
    }
}
