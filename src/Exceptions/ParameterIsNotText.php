<?php

declare(strict_types=1);

namespace Medas\TestDataCreator\Exceptions;

use Medas\Core\Exceptions\BaseException;

class ParameterIsNotText extends BaseException
{
    public function __construct(string $function, string $type)
    {
        parent::__construct($function, $type);
    }

    public function pattern(): string
    {
        return '"%s" takes text or numbers only, "%s" received';
    }
}
