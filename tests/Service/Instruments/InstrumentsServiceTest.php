<?php

declare(strict_types=1);

namespace TInvest\Core\Tests\Service\Instruments;

use DateTimeImmutable;
use Generator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use TInvest\Core\Component\TInvest\InstrumentsService\Dto\AssetReportEventDto;
use TInvest\Core\Component\TInvest\InstrumentsService\Dto\ConsensusForecastDto;
use TInvest\Core\Component\TInvest\InstrumentsService\Dto\CouponDto;
use TInvest\Core\Component\TInvest\InstrumentsService\Dto\FindInstrumentRequestDto;
use TInvest\Core\Component\TInvest\InstrumentsService\Dto\FindInstrumentResponseDto;
use TInvest\Core\Component\TInvest\InstrumentsService\Dto\GetAssetFundamentalsRequestDto;
use TInvest\Core\Component\TInvest\InstrumentsService\Dto\GetAssetFundamentalsResponseDto;
use TInvest\Core\Component\TInvest\InstrumentsService\Dto\GetAssetReportsRequestDto;
use TInvest\Core\Component\TInvest\InstrumentsService\Dto\GetBondCouponsRequestDto;
use TInvest\Core\Component\TInvest\InstrumentsService\Dto\GetBondEventsRequestDto;
use TInvest\Core\Component\TInvest\InstrumentsService\Dto\GetConsensusForecastsResponseDto;
use TInvest\Core\Component\TInvest\InstrumentsService\Dto\InstrumentDto;
use TInvest\Core\Component\TInvest\InstrumentsService\Dto\InstrumentShortDto;
use TInvest\Core\Component\TInvest\InstrumentsService\Dto\TradingScheduleDto;
use TInvest\Core\Component\TInvest\InstrumentsService\Dto\TradingScheduleRequestDto;
use TInvest\Core\Component\TInvest\InstrumentsService\InstrumentsServiceComponentInterface;
use TInvest\Core\Component\TInvest\InstrumentsService\Mapper\GetInstrumentByResponseMapper;
use TInvest\Core\Component\TInvest\InstrumentsService\Request\GetDividendsRequestDto;
use TInvest\Core\Component\TInvest\Shared\Dto\MoneyDto;
use TInvest\Core\Component\TInvest\Shared\Dto\QuotationDto;
use TInvest\Core\Component\TInvest\Shared\Factory\MoneyFactory;
use TInvest\Core\Component\TInvest\Shared\Factory\QuantityFactory;
use TInvest\Core\Component\TInvest\Shared\Factory\QuotationFactory;
use TInvest\Core\Service\Instruments\InstrumentsService;

final class InstrumentsServiceTest extends TestCase
{
    private function short(string $ticker, string $class, bool $traded = true, ?string $assetUid = null): InstrumentShortDto
    {
        return new InstrumentShortDto(
            ticker: $ticker,
            uid: 'uid-' . $ticker . '-' . $class,
            instrumentType: 'share',
            classCode: $class,
            apiTradeAvailableFlag: $traded,
            assetUid: $assetUid,
        );
    }

    /** @param list<InstrumentShortDto> $found */
    /** @param list<InstrumentShortDto> $found @return array{InstrumentsService, InstrumentsServiceComponentInterface&object{requests: list<array<int, string>>}} */
    private function createService(array $found): array
    {
        $component = new class ($found) implements InstrumentsServiceComponentInterface {
            public array $requests = [];

            public function __construct(
                private readonly array $found,
            ) {
            }

            public function getInstrumentBy(string $id, string $idType, ?string $classCode = null): InstrumentDto
            {
                $this->requests[] = ['getInstrumentBy', $id, $idType];
                $short = $this->found[0] ?? null;
                $uid = $classCode === null && $idType === 'INSTRUMENT_ID_TYPE_FIGI' ? 'figi-uid' : $id;

                // карточка как из ответа GetInstrumentBy: поля сборки — через маппер библиотеки
                return (new GetInstrumentByResponseMapper(new QuantityFactory()))->map((string)json_encode(['instrument' => [
                    'figi' => 'BBG004730N88', 'ticker' => $short?->ticker ?? 'SBER', 'classCode' => 'TQBR', 'isin' => 'RU0009029540',
                    'lot' => '10', 'currency' => 'rub', 'name' => 'Сбербанк', 'exchange' => 'MOEX',
                    'instrumentType' => 'share', 'tradingStatus' => 'INSTRUMENT_TRADING_STATUS_NORMAL', 'buyAvailableFlag' => true,
                    'sellAvailableFlag' => true, 'apiTradeAvailableFlag' => true, 'uid' => $uid, 'realExchange' => 'REAL_EXCHANGE_MOEX',
                    'positionUid' => 'p1', 'instrumentKind' => 'INSTRUMENT_TYPE_SHARE', 'assetUid' => $short?->assetUid ?? 'asset-1',
                ]]));
            }

            public function getDividends(GetDividendsRequestDto $dividendsRequestDto): Generator
            {
                yield from [];
            }

            public function getAssetReports(GetAssetReportsRequestDto $request): Generator
            {
                $this->requests[] = ['getAssetReports', $request->instrumentId];
                yield new AssetReportEventDto(
                    instrumentId: $request->instrumentId,
                    reportDate: null,
                    periodYear: 2025,
                    periodNum: 3,
                    periodType: 'REPORT_TYPE_QUARTER',
                    createdAt: new DateTimeImmutable('2026-11-15T00:00:00Z'),
                );
            }

            public function getBondEvents(GetBondEventsRequestDto $request): Generator
            {
                yield from [];
            }

            public function getBondCoupons(GetBondCouponsRequestDto $request): Generator
            {
                $this->requests[] = ['getBondCoupons', $request->instrumentId];
                yield new CouponDto(
                    figi: 'BBG00ZS7Y5F4',
                    couponDate: new DateTimeImmutable('2027-01-20T00:00:00Z'),
                    couponNumber: 12,
                    fixDate: null,
                    payOneBond: new MoneyDto('RUB', 38.12, 38, 120000000),
                    couponType: 'COUPON_TYPE_REGULAR',
                    couponPeriod: 182,
                );
            }

            public function findInstrument(FindInstrumentRequestDto $request): FindInstrumentResponseDto
            {
                $this->requests[] = ['findInstrument', $request->query];

                return new FindInstrumentResponseDto($this->found);
            }

            public function getAssetFundamentals(GetAssetFundamentalsRequestDto $request): GetAssetFundamentalsResponseDto
            {
                return new GetAssetFundamentalsResponseDto([]);
            }

            public function getConsensusForecasts(): GetConsensusForecastsResponseDto
            {
                return new GetConsensusForecastsResponseDto([
                    new ConsensusForecastDto(
                        uid: 'b1',
                        assetUid: 'asset-1',
                        currency: 'RUB',
                        bestTargetPrice: new QuotationDto(350.0, 350, 0),
                        bestTargetLow: null,
                        bestTargetHigh: null,
                        totalBuyRecommend: 12,
                        totalHoldRecommend: 3,
                        totalSellRecommend: 1,
                        consensus: 'CONSENSUS_BUY',
                        prognosisDate: null,
                        createdAt: null,
                    ),
                    new ConsensusForecastDto(
                        uid: 'b2',
                        assetUid: 'asset-2',
                        currency: 'RUB',
                        bestTargetPrice: null,
                        bestTargetLow: null,
                        bestTargetHigh: null,
                        totalBuyRecommend: 1,
                        totalHoldRecommend: 1,
                        totalSellRecommend: 1,
                        consensus: 'CONSENSUS_HOLD',
                        prognosisDate: null,
                        createdAt: null,
                    ),
                ]);
            }

            public function getTradingSchedule(TradingScheduleRequestDto $request): TradingScheduleDto
            {
                return new TradingScheduleDto($request->exchange, []);
            }
        };

        return [new InstrumentsService($component, new ArrayAdapter()), $component];
    }

    public function testTickerResolvesToMainBoardAmongDuplicates(): void
    {
        [$service, $component] = $this->createService([
            $this->short('SBER', 'TQTD'),
            $this->short('SBER', 'FQBR'),
            $this->short('SBER', 'TQBR'),
        ]);
        self::assertSame('uid-SBER-TQBR', $service->getInstrumentUidByTicker('SBER'));
        self::assertSame(['findInstrument', 'SBER'], $component->requests[0]);
    }

    public function testUnknownTickerReturnsNullNotFirstHit(): void
    {
        [$service] = $this->createService([$this->short('SBERP', 'TQBR'), $this->short('MOEX', 'TQBR')]);
        self::assertNull($service->getInstrumentUidByTicker('SBER'));
    }

    public function testSearchCandidatesRanksMatches(): void
    {
        [$service] = $this->createService([
            $this->short('SBERP', 'TQBR'),
            $this->short('SBER', 'TQBR'),
        ]);
        $candidates = $service->searchCandidates('sber');
        self::assertSame(['SBER', 'SBERP'], array_map(static fn($c): string => $c->instrument->ticker, $candidates));
        self::assertSame([1, 2], array_map(static fn($c): int => $c->rank, $candidates));
    }

    public function testGetConsensusPicksAssetOfTicker(): void
    {
        [$service] = $this->createService([$this->short('SBER', 'TQBR', true, 'asset-1')]);
        $consensus = $service->getConsensus('SBER');
        self::assertNotNull($consensus);
        self::assertSame('CONSENSUS_BUY', $consensus->consensus);
        self::assertSame(16, $consensus->total);
        self::assertSame(350.0, $consensus->bestTargetPrice);
    }

    public function testGetConsensusIsNullWhenAssetIsNotInList(): void
    {
        [$service] = $this->createService([$this->short('SBER', 'TQBR', true, 'asset-9')]);
        self::assertNull($service->getConsensus('SBER'));
    }

    public function testGetBondCouponsUsesInstrumentUid(): void
    {
        [$service, $component] = $this->createService([$this->short('SU26212RMFS4', 'TQCB')]);
        $coupons = $service->getBondCoupons('SU26212RMFS4');
        self::assertCount(1, $coupons);
        self::assertSame(38.12, $coupons[0]->payOneBond);
        self::assertSame('RUB', $coupons[0]->currency);
        self::assertSame(['getBondCoupons', 'uid-SU26212RMFS4-TQCB'], end($component->requests));
    }

    public function testAssetReportsUseInstrumentUidNotAssetUid(): void
    {
        [$service, $component] = $this->createService([$this->short('SBER', 'TQBR', true, 'asset-1')]);
        $reports = $service->getAssetReports('SBER');
        self::assertSame(2025, $reports[0]->periodYear);
        $reportCall = array_values(array_filter($component->requests, static fn(array $r): bool => $r[0] === 'getAssetReports'))[0];
        self::assertSame('uid-SBER-TQBR', $reportCall[1]);
    }
}
