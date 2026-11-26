<?php

declare(strict_types=1);

namespace Medas\TestDataCreator\Functions\Processors;

use Medas\Core\Attributes\Service;
use Medas\TestDataCreator\Exceptions\ParameterIsNotText;

#[Service]
readonly class Concat
{
    /**
     * concat(part, ...): the parts joined into one string. A null part (such as an else-less chance() that missed)
     * adds nothing; anything that isn't text or a number is refused, rather than turned into "1", "Array" or an error
     * further on.
     */
    public function process(array $parameters): string
    {
        return implode(
            '',
            array_map(fn(mixed $parameter): string => $this->toText('concat', $parameter), $parameters)
        );
    }

    public function toText(string $function, mixed $parameter): string
    {
        if ($parameter === null) {
            return '';
        }

        if (is_string($parameter) || is_int($parameter) || is_float($parameter) || $parameter instanceof \Stringable) {
            return (string) $parameter;
        }

        throw new ParameterIsNotText($function, get_debug_type($parameter));
    }
}
