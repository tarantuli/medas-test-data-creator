<?php

declare(strict_types=1);

namespace Medas\TestDataCreator\Functions\Processors;

use Medas\Core\Attributes\Service;
use Medas\TestDataCreator\Exceptions\InvalidIfParameters;

#[Service]
readonly class IfProcessor
{
    /**
     * if(condition, then, else): only the branch that is chosen is evaluated.
     *
     * @param \Closure(mixed): mixed $evaluate
     */
    public function process(array $parameters, \Closure $evaluate): mixed
    {
        if (!array_key_exists(0, $parameters)
                || !array_key_exists(1, $parameters)
                || !array_key_exists(2, $parameters)) {
            throw new InvalidIfParameters($parameters);
        }

        return $evaluate($parameters[0]) ? $evaluate($parameters[1]) : $evaluate($parameters[2]);
    }
}
