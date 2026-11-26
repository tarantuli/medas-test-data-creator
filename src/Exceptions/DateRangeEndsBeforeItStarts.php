<?php

declare(strict_types=1);

namespace Medas\TestDataCreator\Exceptions;

use Medas\Core\Exceptions\BaseException;

class DateRangeEndsBeforeItStarts extends BaseException
{
    public function __construct(int $fromOffset, int $toOffset)
    {
        parent::__construct($fromOffset, $toOffset);
    }

    public function pattern(): string
    {
        return '"date" range from %s to %s days ends before it starts';
    }
}
