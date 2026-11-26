<?php

declare(strict_types=1);

namespace Functional;

use Medas\Core\{Date, Today};
use Medas\TestDataCreator\Exceptions\{DateRangeEndsBeforeItStarts, InvalidDateParameters};
use Medas\TestDataCreator\Functions\Processors\{DateProcessor, FutureDate};
use PHPUnit\Framework\TestCase;

class DateFunctionsTest extends TestCase
{
    private DateProcessor $dateProcessor;

    protected function setUp(): void
    {
        $today = new Today(isDev: true);

        // Pinned, so the expected dates don't depend on the day the test runs; 1 March in a leap year also checks
        // that an offset crosses 29 February correctly
        $today->set(new Date(2028, 3, 1));

        $this->dateProcessor = new DateProcessor($today);
    }

    public function testSingleOffsetIsThatManyDaysFromTodayAndReturnsAMedasDate(): void
    {
        $this->assertEquals(new Date(2028, 3, 1), $this->dateProcessor->process([0]));
        $this->assertEquals(new Date(2028, 2, 29), $this->dateProcessor->process(['-1']));
        $this->assertEquals(new Date(2029, 3, 1), $this->dateProcessor->process(['365']));
    }

    public function testRangeStaysWithinBothEnds(): void
    {
        $earliest = new Date(2027, 3, 2)->toJulianDayNumber();
        $latest = new Date(2028, 2, 29)->toJulianDayNumber();

        for ($i = 0; $i < 200; $i++) {
            $day = $this->dateProcessor->process(['-365', '-1'])->toJulianDayNumber();

            $this->assertGreaterThanOrEqual($earliest, $day);
            $this->assertLessThanOrEqual($latest, $day);
        }
    }

    public function testRangeEndingBeforeItStartsIsRefused(): void
    {
        $this->expectException(DateRangeEndsBeforeItStarts::class);

        $this->dateProcessor->process(['10', '-10']);
    }

    public function testNoOffsetIsRefused(): void
    {
        $this->expectException(InvalidDateParameters::class);

        $this->dateProcessor->process([]);
    }

    public function testNonWholeNumberOffsetIsRefused(): void
    {
        $this->expectException(InvalidDateParameters::class);

        $this->dateProcessor->process(['1.5']);
    }

    public function testTextOffsetIsRefused(): void
    {
        $this->expectException(InvalidDateParameters::class);

        $this->dateProcessor->process(['tomorrow']);
    }

    public function testFutureDateFallsBetweenTomorrowAndMaxDaysAhead(): void
    {
        $futureDate = new FutureDate($this->dateProcessor);
        $tomorrow = new Date(2028, 3, 2)->toJulianDayNumber();

        for ($i = 0; $i < 200; $i++) {
            $day = $futureDate->process(['7'])->toJulianDayNumber();

            $this->assertGreaterThanOrEqual($tomorrow, $day);
            $this->assertLessThanOrEqual($tomorrow + 6, $day);
        }

        // Without a parameter it reaches up to a year ahead, and is still never today
        $this->assertGreaterThanOrEqual($tomorrow, $futureDate->process([])->toJulianDayNumber());
    }
}
