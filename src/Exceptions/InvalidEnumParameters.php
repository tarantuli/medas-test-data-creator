<?php

declare(strict_types=1);

namespace Medas\TestDataCreator\Exceptions;

use Medas\Core\Exceptions\BaseException;

class InvalidEnumParameters extends BaseException
{
    public function __construct(array $parameters)
    {
        parent::__construct($parameters);
    }

    public function pattern(): string
    {
        return '"enum" requires an enum class and a case name, "%s" received';
    }
}
