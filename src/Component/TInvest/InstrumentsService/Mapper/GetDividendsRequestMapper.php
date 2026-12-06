<?php

declare(strict_types=1);

namespace TInvest\Core\Component\TInvest\InstrumentsService\Mapper;

use TInvest\Core\Component\TInvest\InstrumentsService\Request\GetDividendsRequestDto;

final class GetDividendsRequestMapper
{
    public function map(GetDividendsRequestDto $dividendsRequestDto): string
    {
        // Поле — instrumentId (FIGI или UID); даты — RFC3339. С датой «Y-m-d» шлюз отвечает 400, code 3
        // (проверено живьём 2026-12-06).
        $result = json_encode(array_filter([
            'instrumentId' => $dividendsRequestDto->figi,
            'from' => $dividendsRequestDto->from?->format('Y-m-d\TH:i:s.v\Z'),
            'to' => $dividendsRequestDto->to?->format('Y-m-d\TH:i:s.v\Z'),
        ], fn(mixed $value) => !is_null($value)));

        if ($result === false) {
            throw new \RuntimeException('Failed to encode JSON');
        }

        return $result;
    }
}
