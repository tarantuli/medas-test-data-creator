<?php

declare(strict_types=1);

namespace Medas\TestDataCreator\Exceptions;

use Medas\Core\Exceptions\BaseException;

class UnknownEnumCase extends BaseException
{
    public function __construct(string $enum, string $caseName)
    {
        parent::__construct($enum, $caseName);
    }

    public function pattern(): string
    {
        return 'enum "%s" has no case "%s"';
    }
}
