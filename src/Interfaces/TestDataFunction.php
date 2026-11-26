<?php

declare(strict_types=1);

namespace Medas\TestDataCreator\Interfaces;

use Medas\TestDataCreator\Job;

/**
 * A function an application adds to the YAML, for values only it can make, such as a number from its own sequence.
 * Implement it on a #[Service]; it is found like any other implementor. Its name may not be that of a built-in
 * function or of another application function.
 */
interface TestDataFunction
{
    /**
     * The name it is called by in the YAML, as in `name(parameter, ...)`.
     */
    public function name(): string;

    /**
     * @param mixed[] $parameters Already evaluated, as for every function that doesn't branch.
     * @param mixed[] $context The values of the entity being created so far, and `parent` when it is a child.
     */
    public function process(Job $job, array $parameters, array $context): mixed;
}
