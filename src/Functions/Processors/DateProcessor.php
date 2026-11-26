<?php

declare(strict_types=1);

namespace Medas\TestDataCreator\Functions\Processors;

use Medas\Core\{Attributes\Service, Date, Today};
use Medas\TestDataCreator\Exceptions\{DateRangeEndsBeforeItStarts, InvalidDateParameters};

#[Service]
readonly class DateProcessor
{
    public function __construct(
        private Today $today,
    )
    {
    }

    /**
     * date(offset) is the date `offset` days from today; date(fromOffset, toOffset) a random date in that range,
     * both ends included. Negative offsets lie in the past. Today is medas' Today, so a date pinned with Today::set()
     * in dev or test is respected.
     */
    public function process(array $parameters): Date
    {
        $count = count($parameters);

        if ($count < 1 || $count > 2) {
            throw new InvalidDateParameters($parameters);
        }

        foreach ($parameters as $parameter) {
            if (!is_numeric($parameter) || (int) $parameter != $parameter) {
                throw new InvalidDateParameters($parameters);
            }
        }

        $fromOffset = (int) $parameters[0];
        $toOffset = (int) ($parameters[1] ?? $fromOffset);

        if ($toOffset < $fromOffset) {
            throw new DateRangeEndsBeforeItStarts($fromOffset, $toOffset);
        }

        return $this->daysFromToday(mt_rand($fromOffset, $toOffset));
    }

    public function daysFromToday(int $offset): Date
    {
        return Date::fromJulianDayNumber($this->today->get()->toJulianDayNumber() + $offset);
    }
}
