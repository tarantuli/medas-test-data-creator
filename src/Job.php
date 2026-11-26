<?php

declare(strict_types=1);

namespace Medas\TestDataCreator;

use Faker\Generator;

class Job
{
    public Definitions\Data $data;
    public bool $printProgress = false;
    public Generator $faker;

    /** @var array<string, object[]> The results of filterOnce(), per parameter set. */
    public array $filterOnceResults = [];

    public function __construct(
        public string $directory,
    )
    {
    }
}
