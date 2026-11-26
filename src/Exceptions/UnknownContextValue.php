<?php

declare(strict_types=1);

namespace Medas\TestDataCreator\Exceptions;

use Medas\Core\Exceptions\BaseException;

class UnknownContextValue extends BaseException
{
    /** @param string[] $known */
    public function __construct(string $name, array $known)
    {
        parent::__construct($name, $known ? implode(', ', $known) : '(none)');
    }

    public function pattern(): string
    {
        return 'the context has no value "%s"; it has: %s';
    }
}
