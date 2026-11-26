<?php

declare(strict_types=1);

namespace Medas\TestDataCreator\Functions\Processors;

use Medas\Core\Attributes\Service;
use Medas\TestDataCreator\Exceptions\{InvalidEnumParameters, UnknownEnum, UnknownEnumCase};

#[Service]
readonly class EnumCase
{
    /**
     * enum(Enum/Class, CaseName): the enum case of that name, so a YAML file can say Manual instead of the backing
     * value 2. The class is written with slashes, as the function parser takes a backslash as an escape.
     */
    public function process(array $parameters): \UnitEnum
    {
        if (count($parameters) !== 2 || !is_string($parameters[0]) || !is_string($parameters[1])) {
            throw new InvalidEnumParameters($parameters);
        }

        $enum = str_replace('/', '\\', $parameters[0]);

        if (!enum_exists($enum)) {
            throw new UnknownEnum($enum);
        }

        foreach ($enum::cases() as $case) {
            if ($case->name === $parameters[1]) {
                return $case;
            }
        }

        throw new UnknownEnumCase($enum, $parameters[1]);
    }
}
