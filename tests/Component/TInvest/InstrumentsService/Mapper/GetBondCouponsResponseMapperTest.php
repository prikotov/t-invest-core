<?php

declare(strict_types=1);

namespace TInvest\Core\Tests\Component\TInvest\InstrumentsService\Mapper;

use PHPUnit\Framework\TestCase;
use TInvest\Core\Component\TInvest\InstrumentsService\Mapper\GetBondCouponsResponseMapper;
use TInvest\Core\Component\TInvest\Shared\Factory\MoneyFactory;

final class GetBondCouponsResponseMapperTest extends TestCase
{
    public function testMapReturnsCouponDtos(): void
    {
        $json = (string)json_encode([
            'events' => [
                [
                    'figi' => 'BBG00ZS7Y5F4',
                    'couponDate' => '2027-01-20T00:00:00Z',
                    'couponNumber' => 12,
                    'fixDate' => '2027-01-16T00:00:00Z',
                    'payOneBond' => ['currency' => 'RUB', 'units' => '38', 'nano' => 120000000],
                    'couponType' => 'COUPON_TYPE_REGULAR',
                    'couponPeriod' => 182,
                ],
            ],
        ]);
        $coupons = iterator_to_array((new GetBondCouponsResponseMapper(new MoneyFactory()))->map($json));
        self::assertCount(1, $coupons);
        self::assertSame(12, $coupons[0]->couponNumber);
        self::assertNotNull($coupons[0]->payOneBond);
        self::assertSame(38.12, $coupons[0]->payOneBond->value);
        self::assertSame('RUB', $coupons[0]->payOneBond->currency);
        self::assertSame('COUPON_TYPE_REGULAR', $coupons[0]->couponType);
        self::assertSame(182, $coupons[0]->couponPeriod);
        self::assertSame('2027-01-20', $coupons[0]->couponDate?->format('Y-m-d'));
    }

    public function testMapReturnsEmptyWhenNoEvents(): void
    {
        $coupons = iterator_to_array((new GetBondCouponsResponseMapper(new MoneyFactory()))->map('{}'));
        self::assertSame([], $coupons);
    }
}
