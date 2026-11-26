<?php

declare(strict_types=1);

namespace Functional;

use Medas\EntityManager\{EntityManager, Repository, Selector\Selector};
use Medas\TestDataCreator\Functions\Processors\Filter;
use Medas\TestDataCreator\Job;
use PHPUnit\Framework\TestCase;

// EntityManager and Repository are readonly, which PHPUnit can't double: these tests
// use readonly subclasses that skip the parent constructor, and count their calls in a
// plain object, as a readonly class can't change its own properties.
class FilterOnceTest extends TestCase
{
    private \stdClass $calls;

    public function testQueriesOncePerParameterSetAndNeverFlushes(): void
    {
        $products = [new \stdClass(), new \stdClass()];
        $brands = [new \stdClass()];
        $filter = new Filter($this->entityManager(), $this->repository([$products, $brands]));
        $job = new Job(__DIR__);

        $this->assertSame(
            $products,
            $filter->processOnce($job, ['App/Product', 'status', 'active'])
        );

        $this->assertSame(
            $products,
            $filter->processOnce($job, ['App/Product', 'status', 'active'])
        );

        $this->assertSame($brands, $filter->processOnce($job, ['App/Brand']));
        $this->assertSame(2, $this->calls->fetch);
        $this->assertSame(0, $this->calls->flush);
    }

    public function testTellsEntityValuesApartByIdentity(): void
    {
        $filter = new Filter($this->entityManager(), $this->repository([[], []]));
        $job = new Job(__DIR__);

        // Two brands with the same (empty) contents are still two parameter sets
        $filter->processOnce($job, ['App/Product', 'brand', $firstBrand = new \stdClass()]);

        $filter->processOnce($job, ['App/Product', 'brand', new \stdClass()]);
        $filter->processOnce($job, ['App/Product', 'brand', $firstBrand]);

        $this->assertSame(2, $this->calls->fetch);
    }

    public function testFilterStillFlushesFirst(): void
    {
        new Filter($this->entityManager(), $this->repository([[]]))->process(['App/Product']);

        $this->assertSame(1, $this->calls->flush);
        $this->assertSame(1, $this->calls->fetch);
    }

    private function entityManager(): EntityManager
    {
        return new readonly class($this->calls) extends EntityManager {
            public function __construct(
                private \stdClass $calls,
            )
            {
            }

            public function flush(): void
            {
                $this->calls->flush++;
            }
        };
    }

    /** @param array[] $results Returned by the consecutive fetches */
    private function repository(array $results): Repository
    {
        return new readonly class($this->calls, $results) extends Repository {
            public function __construct(
                private \stdClass $calls,
                private array     $results,
            )
            {
            }

            public function fetch(Selector $selector, array $arguments = [], bool $trackChanges = true): array
            {
                return $this->results[$this->calls->fetch++];
            }
        };
    }

    protected function setUp(): void
    {
        $this->calls = new \stdClass();
        $this->calls->flush = 0;
        $this->calls->fetch = 0;
    }
}
