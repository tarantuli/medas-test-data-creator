<?php

declare(strict_types=1);

namespace Medas\TestDataCreator\Exceptions;

use Medas\Core\Exceptions\BaseException;

class UnknownContextProperty extends BaseException
{
    public function __construct(string $reference, string $followed, string $type, string $property)
    {
        parent::__construct($reference, $followed, $type, $property);
    }

    public function pattern(): string
    {
        return 'in "$%s", "%s" is a %s, which has no property "%s"';
    }
}
