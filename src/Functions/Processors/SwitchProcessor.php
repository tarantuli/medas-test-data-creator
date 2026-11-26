<?php

declare(strict_types=1);

namespace Medas\TestDataCreator\Functions\Processors;

use Medas\Core\Attributes\Service;

#[Service]
readonly class SwitchProcessor
{
    /**
     * switch(percentage:value, ...): picks one value by weight; only the value picked is evaluated. When the
     * percentages add up to less than 100, the rest of the time it returns null.
     *
     * @param \Closure(mixed): mixed $evaluate
     */
    public function process(array $parameters, \Closure $evaluate): mixed
    {
        $rand = mt_rand(1, 100);
        $cumulative = 0;

        foreach ($parameters as $parameter) {
            [$chance, $result] = explode(':', $parameter, 2);

            if ($rand <= ($cumulative += (int) $chance)) {
                return $evaluate($result);
            }
        }

        return null;
    }
}
