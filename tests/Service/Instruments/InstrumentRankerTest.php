<?php

declare(strict_types=1);

namespace TInvest\Core\Tests\Service\Instruments;

use PHPUnit\Framework\TestCase;
use TInvest\Core\Component\TInvest\InstrumentsService\Dto\InstrumentShortDto;
use TInvest\Core\Service\Instruments\InstrumentRanker;

final class InstrumentRankerTest extends TestCase
{
    private function instrument(string $ticker, string $class, bool $traded = true, string $name = '', ?string $isin = null): InstrumentShortDto
    {
        return new InstrumentShortDto(
            ticker: $ticker,
            uid: 'uid-' . $ticker . '-' . $class,
            instrumentType: 'share',
            classCode: $class,
            apiTradeAvailableFlag: $traded,
            name: $name,
            isin: $isin,
        );
    }

    public function testExactTickerFirstThenPrefixThenName(): void
    {
        $ranker = new InstrumentRanker();
        $ranked = $ranker->rank([
            $this->instrument('SBERP', 'TQBR', true, 'Сбербанк прив.'),
            $this->instrument('SBER', 'TQBR', true, 'Сбербанк'),
            $this->instrument('MOEX', 'TQBR', true, 'Moscow Exchange Sber'),
        ], 'sber');
        self::assertSame(['SBER', 'SBERP', 'MOEX'], array_map(static fn(array $r): string => $r['instrument']->ticker, $ranked));
        self::assertSame(['ticker', 'ticker-prefix', 'name'], array_column($ranked, 'match'));
        self::assertSame([1, 2, 3], array_column($ranked, 'rank'));
    }

    public function testBestByTickerPrefersMainBoardAndTraded(): void
    {
        $ranker = new InstrumentRanker();
        $best = $ranker->bestByTicker([
            $this->instrument('SBER', 'FQBR'),
            $this->instrument('SBER', 'TQBR'),
            $this->instrument('SBER', 'TQTD'),
        ], 'SBER');
        self::assertSame('uid-SBER-TQBR', $best?->uid);

        // приоритет площадки важнее доступности: TQBR без API-торговли (0+1) лучше TQTF с торговлёй (2)
        $best = $ranker->bestByTicker([
            $this->instrument('SBER', 'TQTF', true),
            $this->instrument('SBER', 'TQBR', false),
        ], 'SBER');
        self::assertSame('uid-SBER-TQBR', $best?->uid);
    }

    public function testBestByTickerIsNullWithoutExactMatch(): void
    {
        $ranker = new InstrumentRanker();
        self::assertNull($ranker->bestByTicker([
            $this->instrument('SBERP', 'TQBR'),
            $this->instrument('MOEX', 'TQBR'),
        ], 'SBER'));
    }

    public function testBestByIsin(): void
    {
        $ranker = new InstrumentRanker();
        $best = $ranker->bestByIsin([
            $this->instrument('SBER', 'FQBR', true, 'Сбербанк', 'RU0009029540'),
            $this->instrument('SBER', 'TQBR', true, 'Сбербанк', 'RU0009029540'),
        ], 'RU0009029540');
        self::assertSame('uid-SBER-TQBR', $best?->uid);
    }
}
