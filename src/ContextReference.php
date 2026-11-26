<?php

declare(strict_types=1);

namespace Medas\TestDataCreator;

use Medas\Core\Attributes\Service;

#[Service]
readonly class ContextReference
{
    /**
     * `$name` is the value of `name` in the context; `$name.property.property` follows the properties from there, as
     * in `$parent.tenant`. A missing name or property, or a null on the way, is refused rather than giving null: a
     * typo would otherwise leave a relation empty without a word.
     *
     * @param string $reference Without the leading `$`.
     */
    public function resolve(string $reference, array $context): mixed
    {
        $names = explode('.', $reference);
        $name = array_shift($names);

        if (!array_key_exists($name, $context)) {
            throw new Exceptions\UnknownContextValue($name, array_keys($context));
        }

        $value = $context[$name];
        $followed = $name;

        foreach ($names as $property) {
            if ($value === null) {
                throw new Exceptions\ContextReferencePassesNull($reference, $followed);
            }

            if (!is_object($value) || !property_exists($value, $property)) {
                throw new Exceptions\UnknownContextProperty(
                    $reference,
                    $followed,
                    get_debug_type($value),
                    $property
                );
            }

            $value = $value->$property;
            $followed .= '.' . $property;
        }

        return $value;
    }
}
