<?php

declare(strict_types=1);

namespace TInvest\Core\Component\TInvest\InstrumentsService\Mapper;

use DateTimeImmutable;
use Generator;
use TInvest\Core\Component\TInvest\InstrumentsService\Dto\CouponDto;
use TInvest\Core\Component\TInvest\Shared\Factory\MoneyFactory;

final class GetBondCouponsResponseMapper
{
    public function __construct(
        private readonly MoneyFactory $moneyFactory,
    ) {
    }

    public function map(string $json): Generator
    {
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        foreach ($data['events'] ?? [] as $item) {
            $couponDate = $item['couponDate'] ?? null;
            $fixDate = $item['fixDate'] ?? null;
            yield new CouponDto(
                figi: (string)($item['figi'] ?? ''),
                couponDate: $couponDate !== null ? new DateTimeImmutable($couponDate) : null,
                couponNumber: isset($item['couponNumber']) ? (int)$item['couponNumber'] : null,
                fixDate: $fixDate !== null ? new DateTimeImmutable($fixDate) : null,
                payOneBond: $this->moneyFactory->create($item['payOneBond'] ?? null),
                couponType: (string)($item['couponType'] ?? 'COUPON_TYPE_UNSPECIFIED'),
                couponPeriod: isset($item['couponPeriod']) ? (int)$item['couponPeriod'] : null,
            );
        }
    }
}
