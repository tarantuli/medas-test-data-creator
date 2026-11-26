<?php

declare(strict_types=1);

namespace Functional;

use Faker\Factory;
use Medas\TestDataCreator\Exceptions\{
    InvalidPadParameters,
    NoFakerFormatterSpecified,
    ParameterIsNotText,
    RandomFromEmptyArray
};
use Medas\TestDataCreator\Functions\Processors\{Concat, Faker, Pad, Random};
use Medas\TestDataCreator\Job;
use PHPUnit\Framework\TestCase;

class TextFunctionsTest extends TestCase
{
    public function testConcatJoinsTextAndNumbersAndSkipsNull(): void
    {
        $this->assertSame('SUB-2026-7', new Concat()->process(['SUB-', 2026, '-', null, 7]));
    }

    public function testConcatRefusesWhatIsNotText(): void
    {
        $this->expectException(ParameterIsNotText::class);

        new Concat()->process(['a', ['b']]);
    }

    public function testConcatRefusesBooleans(): void
    {
        $this->expectException(ParameterIsNotText::class);

        new Concat()->process(['a', true]);
    }

    public function testPadPadsOnTheLeftWithZeroesByDefault(): void
    {
        $pad = new Pad(new Concat());

        $this->assertSame('007', $pad->process([7, 3]));
        $this->assertSame('__7', $pad->process([7, 3, '_']));

        // Coerced to an int by the value processor, a 0 pad character still pads with zeroes
        $this->assertSame('007', $pad->process([7, 3, 0]));
    }

    public function testPadDoesNotCutOffAWiderValue(): void
    {
        $this->assertSame('12345', new Pad(new Concat())->process([12345, 3]));
    }

    public function testPadRefusesAMissingOrInvalidWidth(): void
    {
        $this->expectException(InvalidPadParameters::class);

        new Pad(new Concat())->process([7, 'three']);
    }

    public function testFakerCallsTheFormatterWithItsArguments(): void
    {
        $job = $this->job();

        for ($i = 0; $i < 50; $i++) {
            $number = new Faker()->process($job, ['numberBetween', 3, 5]);

            $this->assertGreaterThanOrEqual(3, $number);
            $this->assertLessThanOrEqual(5, $number);
        }
    }

    public function testUniqueFakerNeverRepeatsAValueWithinAJob(): void
    {
        $job = $this->job();
        $faker = new Faker();
        $values = [];

        for ($i = 0; $i < 10; $i++) {
            $values[] = $faker->processUnique($job, ['numberBetween', 1, 10]);
        }

        $this->assertCount(10, array_unique($values));

        // All ten are taken, so an eleventh can't be unique
        $this->expectException(\OverflowException::class);

        $faker->processUnique($job, ['numberBetween', 1, 10]);
    }

    public function testFakerRefusesAMissingFormatter(): void
    {
        $this->expectException(NoFakerFormatterSpecified::class);

        new Faker()->process($this->job(), []);
    }

    public function testRandomPicksAnElementOfTheArray(): void
    {
        $this->assertContains(new Random()->process($this->job(), [['a', 'b']]), ['a', 'b']);
    }

    public function testRandomRefusesAnEmptyArray(): void
    {
        $this->expectException(RandomFromEmptyArray::class);

        new Random()->process($this->job(), [[]]);
    }

    private function job(): Job
    {
        $job = new Job(__DIR__);

        $job->faker = Factory::create('nl_NL');

        return $job;
    }
}
