<?php

declare(strict_types=1);

namespace Medas\TestDataCreator\Exceptions;

use Medas\Core\Exceptions\BaseException;

class RandomFromEmptyArray extends BaseException
{
    public function pattern(): string
    {
        return '"random" received an empty array; if it came from filter(), nothing matched the filters';
    }
}
