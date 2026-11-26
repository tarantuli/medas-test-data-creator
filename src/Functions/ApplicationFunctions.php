<?php

declare(strict_types=1);

namespace Medas\TestDataCreator\Functions;

use Medas\Core\{Attributes\Service, CachedImplementorList};
use Medas\TestDataCreator\{Exceptions, Interfaces\TestDataFunction};

#[Service]
class ApplicationFunctions
{
    private readonly CachedImplementorList $implementors;

    /** @var array<string, TestDataFunction>|null */
    private array|null $byName = null;

    public function __construct()
    {
        $this->implementors = new CachedImplementorList(TestDataFunction::class);
    }

    /**
     * @param string[] $builtInNames An application function may not take one of these names: the built-in would
     *                               silently win.
     *
     * @return array<string, TestDataFunction>
     */
    public function byName(array $builtInNames): array
    {
        if ($this->byName !== null) {
            return $this->byName;
        }

        $byName = [];

        /** @var TestDataFunction $function */
        foreach ($this->implementors->get() as $function) {
            $name = $function->name();

            if (in_array($name, $builtInNames, true)) {
                throw new Exceptions\FunctionNameIsBuiltIn($name, $function::class);
            }

            if (array_key_exists($name, $byName)) {
                throw new Exceptions\FunctionNameTakenTwice(
                    $name,
                    $byName[$name]::class,
                    $function::class
                );
            }

            $byName[$name] = $function;
        }

        return $this->byName = $byName;
    }
}
