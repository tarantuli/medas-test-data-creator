<?php

declare(strict_types=1);

namespace Medas\TestDataCreator\Functions\Processors;

use Medas\Core\Attributes\Service;
use Medas\EntityManager\EntityManager;
use Medas\EntityManager\Repository;
use Medas\EntityManager\Selector\Selectors\WithValues;
use Medas\TestDataCreator\{Exceptions\FilterParametersMustBeOdd, Job};

#[Service]
readonly class Filter
{
    public function __construct(
        private EntityManager $entityManager,
        private Repository    $repository,
    )
    {
    }

    /**
     * filter(Entity/Class, property, value, ...): flushes first, so the entities this job has created so far are
     * found as well, then queries.
     */
    public function process(array $parameters): array
    {
        $this->entityManager->flush();

        return $this->repository->fetch($this->selector($parameters));
    }

    /**
     * filterOnce(Entity/Class, property, value, ...): as filter(), but queried once per job for the same parameters,
     * and without a flush. Each flush compares every entity the entity manager tracks, so a filter() per created
     * entity makes a run slow down as it grows. Only for entities that don't change during the run, such as seeded
     * ones: what the job or a listener creates after the first call is not found.
     */
    public function processOnce(Job $job, array $parameters): array
    {
        $key = $this->cacheKey($parameters);

        if (!array_key_exists($key, $job->filterOnceResults)) {
            $job->filterOnceResults[$key] = $this->repository->fetch($this->selector($parameters));
        }

        return $job->filterOnceResults[$key];
    }

    // An entity or enum case as a value is told apart by its identity, not by its contents
    private function cacheKey(array $parameters): string
    {
        return json_encode(
            array_map(
                fn(mixed $parameter): mixed
                    => is_object($parameter) ? $parameter::class . '#' . spl_object_id($parameter) : $parameter,
                $parameters
            ),
            JSON_THROW_ON_ERROR
        );
    }

    private function selector(array $parameters): WithValues
    {
        $entity = str_replace('/', '\\', $parameters[0]);
        $filters = [];
        $count = count($parameters);

        if ($count % 2 !== 1) {
            throw new FilterParametersMustBeOdd($parameters);
        }

        $filterCount = ($count - 1) / 2;

        for ($i = 0; $i < $filterCount; $i++) {
            $filters[$parameters[$i * 2 + 1]] = $parameters[$i * 2 + 2];
        }

        return new WithValues($entity, $filters);
    }
}
