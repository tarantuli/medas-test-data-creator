<?php

declare(strict_types=1);

namespace Functional;

use Medas\TestDataCreator\Exceptions\InvalidIfParameters;
use Medas\TestDataCreator\Functions\Processors\{Chance, IfProcessor, SwitchProcessor};
use PHPUnit\Framework\TestCase;

// The branching functions must evaluate only the branch they choose: a create() in a branch that isn't taken would
// otherwise still create (and persist) an entity.
class BranchingFunctionsTest extends TestCase
{
    /** @var string[] */
    private array $evaluated = [];

    public function testChanceEvaluatesOnlyTheChosenBranch(): void
    {
        $chance = new Chance();

        $this->assertSame(
            'then',
            $chance->process(['100', 'then', 'else'], $this->recordingEvaluator())
        );

        $this->assertSame(['100', 'then'], $this->evaluated);

        $this->evaluated = [];

        $this->assertSame(
            'else',
            $chance->process(['0', 'then', 'else'], $this->recordingEvaluator())
        );

        $this->assertSame(['0', 'else'], $this->evaluated);
    }

    public function testChanceWithoutElseReturnsNullWithoutEvaluatingThen(): void
    {
        $chance = new Chance();

        $this->assertNull($chance->process(['0', 'then'], $this->recordingEvaluator()));
        $this->assertSame(['0'], $this->evaluated);
    }

    public function testIfEvaluatesOnlyTheChosenBranch(): void
    {
        $if = new IfProcessor();
        $evaluateBooleans = function (mixed $parameter): mixed {
            $this->evaluated[] = $parameter;

            return match ($parameter) {
                'yes' => true,
                'no' => false,
                default => $parameter,
            };
        };

        $this->assertSame('then', $if->process(['yes', 'then', 'else'], $evaluateBooleans));
        $this->assertSame(['yes', 'then'], $this->evaluated);

        $this->evaluated = [];

        $this->assertSame('else', $if->process(['no', 'then', 'else'], $evaluateBooleans));
        $this->assertSame(['no', 'else'], $this->evaluated);
    }

    public function testIfStillRequiresThreeParameters(): void
    {
        $this->expectException(InvalidIfParameters::class);

        new IfProcessor()->process(['yes', 'then'], $this->recordingEvaluator());
    }

    public function testSwitchEvaluatesOnlyThePickedValue(): void
    {
        $switch = new SwitchProcessor();

        $this->assertSame(
            'picked',
            $switch->process(['100:picked', '0:other'], $this->recordingEvaluator())
        );

        $this->assertSame(['picked'], $this->evaluated);
    }

    public function testSwitchEvaluatesNothingWhenNoValueIsPicked(): void
    {
        $switch = new SwitchProcessor();

        $this->assertNull($switch->process(['0:never'], $this->recordingEvaluator()));
        $this->assertSame([], $this->evaluated);
    }

    private function recordingEvaluator(): \Closure
    {
        return function (mixed $parameter): mixed {
            $this->evaluated[] = $parameter;

            return $parameter;
        };
    }
}
