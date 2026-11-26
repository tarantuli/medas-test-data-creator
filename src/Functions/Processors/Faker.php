<?php

declare(strict_types=1);

namespace Medas\TestDataCreator\Functions\Processors;

use Medas\Core\Attributes\Service;
use Medas\TestDataCreator\{Exceptions\NoFakerFormatterSpecified, Job};

/**
 * Any Faker formatter, see https://fakerphp.org/formatters/. The job's Faker keeps the uniqueness per formatter for the
 * whole job, so uniqueFaker(userName) never repeats a user name within one run.
 */
#[Service]
readonly class Faker
{
    /**
     * faker(formatter, argument, ...)
     */
    public function process(Job $job, array $parameters): mixed
    {
        [$formatter, $arguments] = $this->formatterAndArguments($parameters);

        return $job->faker->format($formatter, $arguments);
    }

    /**
     * uniqueFaker(formatter, argument, ...): as faker(), never returning the same value twice in one job. Faker throws
     * an OverflowException once it runs out of unique values.
     */
    public function processUnique(Job $job, array $parameters): mixed
    {
        [$formatter, $arguments] = $this->formatterAndArguments($parameters);

        return $job->faker->unique()->$formatter(...$arguments);
    }

    /** @return array{string, mixed[]} */
    private function formatterAndArguments(array $parameters): array
    {
        $formatter = $parameters[0] ?? '';

        if (!is_string($formatter) || $formatter === '') {
            throw new NoFakerFormatterSpecified($parameters);
        }

        return [$formatter, array_slice($parameters, 1)];
    }
}
