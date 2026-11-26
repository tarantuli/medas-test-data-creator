<?php

declare(strict_types=1);

namespace Medas\TestDataCreator\Exceptions;

use Medas\Core\Exceptions\BaseException;

class FunctionNameIsBuiltIn extends BaseException
{
    public function __construct(string $name, string $functionClass)
    {
        parent::__construct($name, $functionClass);
    }

    public function pattern(): string
    {
        return 'function name "%s" of %s is already taken by a built-in function';
    }
}
