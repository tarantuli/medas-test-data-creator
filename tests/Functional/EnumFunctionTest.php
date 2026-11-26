<?php

declare(strict_types=1);

namespace Functional;

use Medas\TestDataCreator\Exceptions\{InvalidEnumParameters, UnknownEnum, UnknownEnumCase};
use Medas\TestDataCreator\Functions\Processors\EnumCase;
use Medas\TestDataCreatorTest\MockUps\RenewalType;
use PHPUnit\Framework\TestCase;

class EnumFunctionTest extends TestCase
{
    public function testReturnsTheCaseOfThatName(): void
    {
        $this->assertSame(
            RenewalType::Manual,
            new EnumCase()->process(['Medas/TestDataCreatorTest/MockUps/RenewalType', 'Manual'])
        );
    }

    public function testRefusesAnUnknownCase(): void
    {
        $this->expectException(UnknownEnumCase::class);

        new EnumCase()->process(['Medas/TestDataCreatorTest/MockUps/RenewalType', 'manual']);
    }

    public function testRefusesAnUnknownEnum(): void
    {
        $this->expectException(UnknownEnum::class);

        new EnumCase()->process(['Medas/TestDataCreatorTest/MockUps/NoSuchEnum', 'Manual']);
    }

    public function testRefusesABackingValueInsteadOfACaseName(): void
    {
        $this->expectException(InvalidEnumParameters::class);

        // The value processor has made an int of "2" by then
        new EnumCase()->process(['Medas/TestDataCreatorTest/MockUps/RenewalType', 2]);
    }
}
