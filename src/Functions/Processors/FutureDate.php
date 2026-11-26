<?php

declare(strict_types=1);

namespace Medas\TestDataCreator\Functions\Processors;

use Medas\Core\{Attributes\Service, Date};

#[Service]
readonly class FutureDate
{
    private const int DEFAULT_MAX_DAYS_AHEAD = 365;

    public function __construct(
        private DateProcessor $dateProcessor,
    )
    {
    }

    /**
     * futureDate(maxDays?): a random date from tomorrow up to `maxDays` days ahead (365 by default). Shorthand for
     * date(1, maxDays).
     */
    public function process(array $parameters): Date
    {
        return $this->dateProcessor->process([1, $parameters[0] ?? self::DEFAULT_MAX_DAYS_AHEAD]);
    }
}
