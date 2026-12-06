<?php

declare(strict_types=1);

namespace TInvest\Core\Tests\Component\TInvest\InstrumentsService;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use TInvest\Core\Component\TInvest\InstrumentsService\Dto\FindInstrumentRequestDto;
use TInvest\Core\Component\TInvest\InstrumentsService\Dto\GetBondCouponsRequestDto;
use TInvest\Core\Component\TInvest\InstrumentsService\Dto\GetConsensusForecastsResponseDto;
use TInvest\Core\Component\TInvest\InstrumentsService\Dto\TradingScheduleRequestDto;
use TInvest\Core\Component\TInvest\InstrumentsService\InstrumentsServiceComponent;
use TInvest\Core\Component\TInvest\InstrumentsService\Mapper\FindInstrumentRequestMapper;
use TInvest\Core\Component\TInvest\InstrumentsService\Mapper\FindInstrumentResponseMapper;
use TInvest\Core\Component\TInvest\InstrumentsService\Mapper\GetAssetFundamentalsRequestMapper;
use TInvest\Core\Component\TInvest\InstrumentsService\Mapper\GetAssetFundamentalsResponseMapper;
use TInvest\Core\Component\TInvest\InstrumentsService\Mapper\GetAssetReportsRequestMapper;
use TInvest\Core\Component\TInvest\InstrumentsService\Mapper\GetAssetReportsResponseMapper;
use TInvest\Core\Component\TInvest\InstrumentsService\Mapper\GetBondCouponsRequestMapper;
use TInvest\Core\Component\TInvest\InstrumentsService\Mapper\GetBondCouponsResponseMapper;
use TInvest\Core\Component\TInvest\InstrumentsService\Mapper\GetBondEventsRequestMapper;
use TInvest\Core\Component\TInvest\InstrumentsService\Mapper\GetBondEventsResponseMapper;
use TInvest\Core\Component\TInvest\InstrumentsService\Mapper\GetConsensusForecastsResponseMapper;
use TInvest\Core\Component\TInvest\InstrumentsService\Mapper\GetDividendsRequestMapper;
use TInvest\Core\Component\TInvest\InstrumentsService\Mapper\GetDividendsResponseMapper;
use TInvest\Core\Component\TInvest\InstrumentsService\Mapper\GetInstrumentByResponseMapper;
use TInvest\Core\Component\TInvest\InstrumentsService\Mapper\TradingScheduleMapper;
use TInvest\Core\Component\TInvest\InstrumentsService\Mapper\TradingScheduleRequestMapper;
use TInvest\Core\Component\TInvest\InstrumentsService\Request\GetDividendsRequestDto;
use TInvest\Core\Component\TInvest\Shared\Factory\MoneyFactory;
use TInvest\Core\Component\TInvest\Shared\Factory\QuantityFactory;
use TInvest\Core\Component\TInvest\Shared\Factory\QuotationFactory;

final class InstrumentsServiceComponentTest extends TestCase
{
    private MockHandler $mockHandler;
    /** @var list<array<string, mixed>> */
    private array $transactions = [];

    protected function setUp(): void
    {
        $this->mockHandler = new MockHandler();
        $this->transactions = [];
    }

    private function createComponent(): InstrumentsServiceComponent
    {
        $stack = HandlerStack::create($this->mockHandler);
        $stack->push(Middleware::history($this->transactions));
        $client = new Client(['handler' => $stack]);
        $money = new MoneyFactory();
        $quotation = new QuotationFactory();

        return new InstrumentsServiceComponent(
            'test-token',
            'https://invest-public-api.test.local/',
            $client,
            new NullLogger(),
            new GetDividendsRequestMapper(),
            new GetInstrumentByResponseMapper(new QuantityFactory()),
            new GetDividendsResponseMapper($money, $quotation),
            new FindInstrumentRequestMapper(),
            new FindInstrumentResponseMapper(),
            new GetAssetFundamentalsRequestMapper(),
            new GetAssetFundamentalsResponseMapper(),
            new TradingScheduleRequestMapper(),
            new TradingScheduleMapper(),
            new GetAssetReportsRequestMapper(),
            new GetAssetReportsResponseMapper(),
            new GetBondEventsRequestMapper(),
            new GetBondEventsResponseMapper($money, $quotation),
            new GetBondCouponsRequestMapper(),
            new GetBondCouponsResponseMapper($money),
            new GetConsensusForecastsResponseMapper($quotation),
        );
    }

    private function queueResponse(int $status, string $body): void
    {
        $this->mockHandler->append(new Response($status, ['Content-Type' => 'application/json'], $body));
    }

    public function testGetBondCouponsSendsInstrumentIdAndMapsEvents(): void
    {
        $this->queueResponse(200, (string)json_encode(['events' => [
            ['figi' => 'BBG00ZS7Y5F4', 'couponDate' => '2027-01-20T00:00:00Z', 'couponNumber' => 12,
                'fixDate' => '2027-01-16T00:00:00Z', 'payOneBond' => ['currency' => 'RUB', 'units' => '38', 'nano' => 120000000],
                'couponType' => 'COUPON_TYPE_REGULAR', 'couponPeriod' => 182],
        ]]));
        $coupons = iterator_to_array($this->createComponent()->getBondCoupons(
            new GetBondCouponsRequestDto('uid-1', new \DateTimeImmutable('2026-01-01'), new \DateTimeImmutable('2027-12-31')),
        ));
        self::assertCount(1, $coupons);
        self::assertSame(38.12, $coupons[0]->payOneBond?->value);
        $request = $this->transactions[0]['request'];
        self::assertSame(
            'https://invest-public-api.test.local/tinkoff.public.invest.api.contract.v1.InstrumentsService/GetBondCoupons',
            (string)$request->getUri(),
        );
        self::assertSame('Bearer test-token', $request->getHeaderLine('Authorization'));
        $body = json_decode((string)$request->getBody(), true);
        self::assertSame('uid-1', $body['instrumentId']);
        self::assertSame('2026-01-01T00:00:00.000Z', $body['from']);
    }

    public function testGetConsensusForecastsPostsWithEmptyBody(): void
    {
        $this->queueResponse(200, (string)json_encode(['items' => [
            ['uid' => 'b1', 'assetUid' => 'a1', 'totalBuyRecommend' => 12, 'consensus' => 'CONSENSUS_BUY',
                'currency' => 'RUB', 'bestTargetPrice' => ['units' => '350', 'nano' => 0]],
        ]]));
        $response = $this->createComponent()->getConsensusForecasts();
        self::assertInstanceOf(GetConsensusForecastsResponseDto::class, $response);
        self::assertSame('a1', $response->items[0]->assetUid);
        $request = $this->transactions[0]['request'];
        self::assertSame(
            'https://invest-public-api.test.local/tinkoff.public.invest.api.contract.v1.InstrumentsService/GetConsensusForecasts',
            (string)$request->getUri(),
        );
        self::assertSame('{}', (string)$request->getBody());
    }

    public function testFindInstrumentSendsKindAndTradeFlagAndKeepsNames(): void
    {
        $this->mockHandler->append(new Response(200, [], (string)json_encode(['instruments' => [
            ['ticker' => 'SBER', 'uid' => 'u1', 'instrumentType' => 'share', 'classCode' => 'TQBR',
                'apiTradeAvailableFlag' => true, 'figi' => 'BBG004730N88', 'isin' => 'RU0009029540',
                'name' => 'Сбербанк', 'lot' => 10, 'currency' => 'rub', 'assetUid' => 'a1'],
        ]])));
        $response = $this->createComponent()->findInstrument(new FindInstrumentRequestDto('SBER', 'INSTRUMENT_TYPE_SHARE', false));
        self::assertSame('Сбербанк', $response->instruments[0]->name);
        self::assertSame('RU0009029540', $response->instruments[0]->isin);
        self::assertSame(10, $response->instruments[0]->lot);
        self::assertSame('a1', $response->instruments[0]->assetUid);
        $body = json_decode((string)$this->transactions[0]['request']->getBody(), true);
        self::assertSame('INSTRUMENT_TYPE_SHARE', $body['instrumentKind']);
        self::assertFalse($body['apiTradeAvailableFlag']);
    }

    public function testTradingScheduleKeepsAuctionAndPremarketTimes(): void
    {
        $this->queueResponse(200, (string)json_encode(['exchanges' => [[
            'exchange' => 'MOEX',
            'days' => [[
                'date' => '2026-12-04T00:00:00Z', 'isTradingDay' => true,
                'startTime' => '2026-12-04T06:10:00Z', 'endTime' => '2026-12-04T15:54:59Z',
                'openingAuctionStartTime' => '2026-12-04T06:00:00Z', 'closingAuctionEndTime' => '2026-12-04T15:59:30Z',
                'closingAuctionStartTime' => '2026-12-04T15:55:00Z', 'openingAuctionEndTime' => '2026-12-04T06:09:59Z',
            ]],
        ]]]));
        $schedule = $this->createComponent()->getTradingSchedule(new TradingScheduleRequestDto('MOEX', '2026-12-04', '2026-12-04'));
        $day = $schedule->days[0];
        self::assertSame('2026-12-04T06:00:00+00:00', $day->openingAuctionStartTime?->format('Y-m-d\TH:i:sP'));
        self::assertSame('2026-12-04T15:59:30+00:00', $day->closingAuctionEndTime?->format('Y-m-d\TH:i:sP'));
        self::assertNull($day->premarketStartTime);
    }

    public function testGetDividendsIsReadOnlyPost(): void
    {
        $this->queueResponse(200, '{"dividends":[]}');
        iterator_to_array($this->createComponent()->getDividends(
            new GetDividendsRequestDto('BBG004730N88', new \DateTimeImmutable('2025-01-01'), new \DateTimeImmutable('2027-01-01')),
        ));
        $request = $this->transactions[0]['request'];
        self::assertSame(
            'https://invest-public-api.test.local/tinkoff.public.invest.api.contract.v1.InstrumentsService/GetDividends',
            (string)$request->getUri(),
        );
        // с датой «Y-m-d» и полем figi шлюз отвечает 400 (code 3) — проверено живьём 2026-12-06
        self::assertSame(
            ['instrumentId' => 'BBG004730N88', 'from' => '2025-01-01T00:00:00.000Z', 'to' => '2027-01-01T00:00:00.000Z'],
            json_decode((string)$request->getBody(), true),
        );
    }
}
