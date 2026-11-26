<?php

declare(strict_types=1);

namespace Medas\TestDataCreator\Exceptions;

use Medas\Core\Exceptions\BaseException;

class FunctionNameTakenTwice extends BaseException
{
    public function __construct(string $name, string $firstClass, string $secondClass)
    {
        parent::__construct($name, $firstClass, $secondClass);
    }

    public function pattern(): string
    {
        return 'function name "%s" is taken by both %s and %s';
    }
}
