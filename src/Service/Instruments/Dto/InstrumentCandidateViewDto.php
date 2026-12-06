<?php

declare(strict_types=1);

namespace TInvest\Core\Service\Instruments\Dto;

use TInvest\Core\Component\TInvest\InstrumentsService\Dto\InstrumentShortDto;

/** Строка ранжированного поиска: чем меньше rank, тем точнее совпадение. */
final readonly class InstrumentCandidateViewDto
{
    public function __construct(
        public readonly int $rank,
        public readonly string $match,
        public readonly InstrumentShortDto $instrument,
    ) {
    }
}
