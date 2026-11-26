<?php

declare(strict_types=1);

namespace Medas\TestDataCreator\Exceptions;

use Medas\Core\Exceptions\BaseException;

class NoFakerFormatterSpecified extends BaseException
{
    public function __construct(array $parameters)
    {
        parent::__construct($parameters);
    }

    public function pattern(): string
    {
        return '"faker" and "uniqueFaker" require a formatter name as their first parameter, "%s" received';
    }
}
