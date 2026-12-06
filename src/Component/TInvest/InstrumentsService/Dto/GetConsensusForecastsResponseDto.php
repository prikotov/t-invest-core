<?php

declare(strict_types=1);

namespace TInvest\Core\Component\TInvest\InstrumentsService\Dto;

final readonly class GetConsensusForecastsResponseDto
{
    /**
     * @param list<ConsensusForecastDto> $items
     */
    public function __construct(
        public array $items,
    ) {
    }
}
