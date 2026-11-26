<?php

declare(strict_types=1);

namespace Medas\TestDataCreator\Exceptions;

use Medas\Core\Exceptions\BaseException;

class UnknownEnum extends BaseException
{
    public function __construct(string $enum)
    {
        parent::__construct($enum);
    }

    public function pattern(): string
    {
        return 'enum "%s" does not exist';
    }
}
