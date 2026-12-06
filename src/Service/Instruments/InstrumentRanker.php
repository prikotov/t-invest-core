<?php

declare(strict_types=1);

namespace TInvest\Core\Service\Instruments;

use TInvest\Core\Component\TInvest\InstrumentsService\Dto\InstrumentShortDto;

/**
 * Отбор инструментов из ответа FindInstrument.
 *
 * FindInstrument возвращает до ~100 строк без сортировки; у одного тикера бывает
 * несколько инструментов под разными площадками (SBER: 7 UID, у части лот 10).
 * Ранг: 1 — точный тикер или начало ISIN, 2 — начало тикера, 3 — вхождение в имя.
 * Лучший по тикеру — основная площадка (PREFERRED_CLASSES), затем API-торгуемый.
 */
final class InstrumentRanker
{
    /** Площадки основного режима идут первыми; вечерние и OTC — последними. */
    public const PREFERRED_CLASSES = ['TQBR', 'TQCB', 'TQTF', 'TQTD', 'FQBR', 'TQOB', 'TQTF'];

    /**
     * @param list<InstrumentShortDto> $instruments
     *
     * @return list<array{rank: int, match: string, instrument: InstrumentShortDto}>
     */
    public function rank(array $instruments, string $query): array
    {
        $q = mb_strtolower(trim($query), 'UTF-8');
        $out = [];
        foreach ($instruments as $instrument) {
            $ticker = mb_strtolower($instrument->ticker, 'UTF-8');
            $name = mb_strtolower((string)$instrument->name, 'UTF-8');
            $isin = (string)$instrument->isin;
            if ($ticker === $q) {
                $rank = 1;
                $match = 'ticker';
            } elseif ($isin !== '' && str_starts_with($isin, mb_strtoupper($q, 'UTF-8'))) {
                $rank = 1;
                $match = 'isin';
            } elseif ($ticker !== '' && str_starts_with($ticker, $q)) {
                $rank = 2;
                $match = 'ticker-prefix';
            } elseif ($name !== '' && str_contains($name, $q)) {
                $rank = 3;
                $match = 'name';
            } else {
                continue;
            }
            $out[] = ['rank' => $rank, 'match' => $match, 'instrument' => $instrument];
        }
        usort($out, static fn(array $a, array $b): int => [
            $a['rank'],
            $a['instrument']->apiTradeAvailableFlag ? 0 : 1,
            mb_strlen((string)$a['instrument']->name, 'UTF-8'),
        ] <=> [
            $b['rank'],
            $b['instrument']->apiTradeAvailableFlag ? 0 : 1,
            mb_strlen((string)$b['instrument']->name, 'UTF-8'),
        ]);
        return $out;
    }

    /**
     * Точное совпадение тикера (без учёта регистра); без совпадения — null,
     * первый попавшийся инструмент не подставляется.
     *
     * @param list<InstrumentShortDto> $instruments
     */
    public function bestByTicker(array $instruments, string $ticker): ?InstrumentShortDto
    {
        $best = null;
        $bestPriority = PHP_INT_MAX;
        foreach ($instruments as $instrument) {
            if (strcasecmp($instrument->ticker, $ticker) !== 0) {
                continue;
            }
            $priority = $this->classPriority($instrument->classCode, $instrument->apiTradeAvailableFlag);
            if ($priority < $bestPriority) {
                $best = $instrument;
                $bestPriority = $priority;
            }
        }
        return $best;
    }

    /**
     * Точное совпадение ISIN или начало ISIN; лучший — по приоритету площадки.
     *
     * @param list<InstrumentShortDto> $instruments
     */
    public function bestByIsin(array $instruments, string $isin): ?InstrumentShortDto
    {
        $best = null;
        $bestPriority = PHP_INT_MAX;
        /** @var array{rank: int, match: string, instrument: InstrumentShortDto} $row */
        foreach ($this->rank($instruments, $isin) as $row) {
            if ($row['match'] !== 'isin') {
                continue;
            }
            $priority = $this->classPriority(
                $row['instrument']->classCode,
                $row['instrument']->apiTradeAvailableFlag,
            );
            if ($priority < $bestPriority) {
                $best = $row['instrument'];
                $bestPriority = $priority;
            }
        }
        return $best;
    }

    /** Меньше — лучше: индекс в PREFERRED_CLASSES (+1, если недоступен для торговли через API). */
    public function classPriority(?string $classCode, bool $apiTradeAvailable): int
    {
        $index = $classCode !== null ? array_search($classCode, self::PREFERRED_CLASSES, true) : false;

        return ($index === false ? 100 : $index) + ($apiTradeAvailable ? 0 : 1);
    }
}
