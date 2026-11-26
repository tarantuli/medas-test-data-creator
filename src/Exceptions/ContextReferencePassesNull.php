<?php

declare(strict_types=1);

namespace Medas\TestDataCreator\Exceptions;

use Medas\Core\Exceptions\BaseException;

class ContextReferencePassesNull extends BaseException
{
    public function __construct(string $reference, string $followed)
    {
        parent::__construct($reference, $followed);
    }

    public function pattern(): string
    {
        return 'in "$%s", "%s" is null, so there is nothing to follow';
    }
}
