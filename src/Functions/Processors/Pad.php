<?php

declare(strict_types=1);

namespace Medas\TestDataCreator\Functions\Processors;

use Medas\Core\Attributes\Service;
use Medas\TestDataCreator\Exceptions\InvalidPadParameters;

#[Service]
readonly class Pad
{
    private const string DEFAULT_PAD_CHARACTER = '0';

    public function __construct(
        private Concat $concat,
    )
    {
    }

    /**
     * pad(value, width, character?): the value padded on the left to `width` characters, with zeroes by default, as in
     * concat(CLD-, pad(uniqueInt(), 3)). A value already as wide is returned as it is, not cut off.
     */
    public function process(array $parameters): string
    {
        $count = count($parameters);

        if ($count < 2 || $count > 3 || !is_int($parameters[1]) || $parameters[1] < 1) {
            throw new InvalidPadParameters($parameters);
        }

        $padCharacter = $this->concat->toText('pad', $parameters[2] ?? self::DEFAULT_PAD_CHARACTER);

        if ($padCharacter === '') {
            throw new InvalidPadParameters($parameters);
        }

        return str_pad(
            $this->concat->toText('pad', $parameters[0]),
            $parameters[1],
            $padCharacter,
            STR_PAD_LEFT
        );
    }
}
