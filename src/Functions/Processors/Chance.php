<?php

declare(strict_types=1);

namespace Medas\TestDataCreator\Functions\Processors;

use Medas\Core\Attributes\Service;

#[Service]
readonly class Chance
{
    /**
     * chance(percentage, then, else?): only the branch that is chosen is evaluated.
     *
     * @param \Closure(mixed): mixed $evaluate
     */
    public function process(array $parameters, \Closure $evaluate): mixed
    {
        $percentage = $evaluate($parameters[0]);

        if (mt_rand(1, 100) <= $percentage) {
            return $evaluate($parameters[1]);
        }

        if (!array_key_exists(2, $parameters)) {
            return null;
        }

        return $evaluate($parameters[2]);
    }
}
