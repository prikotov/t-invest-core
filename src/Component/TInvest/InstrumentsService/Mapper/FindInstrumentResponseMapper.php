<?php

declare(strict_types=1);

namespace TInvest\Core\Component\TInvest\InstrumentsService\Mapper;

use TInvest\Core\Component\TInvest\InstrumentsService\Dto\FindInstrumentResponseDto;
use TInvest\Core\Component\TInvest\InstrumentsService\Dto\InstrumentShortDto;

final readonly class FindInstrumentResponseMapper
{
    public function map(string $json): FindInstrumentResponseDto
    {
        /** @var array<string, mixed> $data */
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        $instruments = [];
        foreach ($data['instruments'] ?? [] as $item) {
            $instruments[] = new InstrumentShortDto(
                ticker: (string)($item['ticker'] ?? ''),
                uid: (string)($item['uid'] ?? ''),
                instrumentType: (string)($item['instrumentType'] ?? ''),
                classCode: (string)($item['classCode'] ?? ''),
                apiTradeAvailableFlag: (bool)($item['apiTradeAvailableFlag'] ?? false),
                figi: isset($item['figi']) ? (string)$item['figi'] : null,
                isin: isset($item['isin']) ? (string)$item['isin'] : null,
                name: isset($item['name']) ? (string)$item['name'] : null,
                lot: isset($item['lot']) ? (int)$item['lot'] : null,
                currency: isset($item['currency']) ? (string)$item['currency'] : null,
                assetUid: isset($item['assetUid']) ? (string)$item['assetUid'] : null,
                forQualInvestorFlag: (bool)($item['forQualInvestorFlag'] ?? false),
            );
        }

        return new FindInstrumentResponseDto($instruments);
    }
}
