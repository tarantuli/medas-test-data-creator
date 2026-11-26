<?php

declare(strict_types=1);

namespace Medas\TestDataCreator\Exceptions;

use Medas\Core\Exceptions\BaseException;

class InvalidPadParameters extends BaseException
{
    public function __construct(array $parameters)
    {
        parent::__construct($parameters);
    }

    public function pattern(): string
    {
        return '"pad" requires a value, a width of at least 1 and an optional non-empty pad character, "%s" received';
    }
}
