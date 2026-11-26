<?php

declare(strict_types=1);

namespace Medas\TestDataCreator\Functions\Processors;

use Medas\Core\Attributes\Service;
use Medas\TestDataCreator\Exceptions\RandomFromEmptyArray;
use Medas\TestDataCreator\Job;

#[Service]
readonly class Random
{
    /**
     * random(array): one element of the array. An empty array, such as a filter() that matched nothing, is refused:
     * Faker would return null, which a nullable relation would silently accept.
     */
    public function process(Job $job, array $parameters): mixed
    {
        if (($parameters[0] ?? null) === []) {
            throw new RandomFromEmptyArray();
        }

        return $job->faker->randomElement($parameters[0] ?? null);
    }
}
