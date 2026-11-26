<?php

declare(strict_types=1);

namespace Medas\TestDataCreator\Exceptions;

use Medas\Core\Exceptions\BaseException;

class InvalidDateParameters extends BaseException
{
    public function __construct(array $parameters)
    {
        parent::__construct($parameters);
    }

    public function pattern(): string
    {
        return '"date" requires one or two whole-number day offsets, "%s" received';
    }
}
