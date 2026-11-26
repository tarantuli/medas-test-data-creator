<?php

declare(strict_types=1);

namespace Medas\TestDataCreator\Functions;

use Medas\Core\Attributes\Service;
use Medas\TestDataCreator\{Exceptions, Job, ValueProcessor};

#[Service]
class Processor
{
    private int $uniqueInt = 0;

    public function __construct(
        private readonly ApplicationFunctions       $applicationFunctions,
        private readonly Processors\Between         $betweenProcessor,
        private readonly Processors\Chance          $chanceProcessor,
        private readonly Processors\Concat          $concatProcessor,
        private readonly Processors\Create          $createProcessor,
        private readonly Processors\DateProcessor   $dateProcessor,
        private readonly Processors\EnumCase        $enumCaseProcessor,
        private readonly Processors\Faker           $fakerProcessor,
        private readonly Processors\Filter          $filterProcessor,
        private readonly Processors\FutureDate      $futureDateProcessor,
        private readonly Processors\IfProcessor     $ifProcessor,
        private readonly Processors\Pad             $padProcessor,
        private readonly Processors\Random          $randomProcessor,
        private readonly Processors\SwitchProcessor $switchProcessor,
    )
    {
    }

    public function applyFunction(
        Job            $job,
        string         $function,
        array          $parameters,
        array          $context,
        ValueProcessor $valueProcessor
    ): mixed
    {
        $evaluate = fn(mixed $parameter): mixed
            => $valueProcessor->process($job, $parameter, $context);

        $builtInFunctions = $this->builtInFunctions($job, $context, $evaluate);

        if (array_key_exists($function, $builtInFunctions)) {
            return $builtInFunctions[$function]($parameters);
        }

        $applicationFunction = $this->applicationFunctions->byName(array_keys($builtInFunctions))[$function] ?? null;

        if ($applicationFunction === null) {
            throw new Exceptions\UnknownFunctionName($function);
        }

        return $applicationFunction->process($job, array_map($evaluate, $parameters), $context);
    }

    /**
     * Each takes the parameters as written. Branching functions evaluate only the parameters of the branch they
     * choose, so a create() in a branch that isn't taken creates nothing; every other function gets them all
     * evaluated first.
     *
     * @return array<string, \Closure(array): mixed>
     */
    private function builtInFunctions(Job $job, array $context, \Closure $evaluate): array
    {
        $branching = [
            'chance'
                => fn(array $parameters)
                => $this->chanceProcessor->process($parameters, $evaluate),
            'if' => fn(array $parameters) => $this->ifProcessor->process($parameters, $evaluate),
            'switch'
                => fn(array $parameters)
                => $this->switchProcessor->process($parameters, $evaluate),
        ];

        $evaluated = [
            'between' => fn(array $parameters) => $this->betweenProcessor->process($parameters),
            'concat' => fn(array $parameters) => $this->concatProcessor->process($parameters),
            'create' => fn(array $parameters) => $this->createProcessor->process($job, $parameters),
            'createArray'
                => fn(array $parameters)
                => $this->createProcessor->processArray($job, $parameters),
            'date' => fn(array $parameters) => $this->dateProcessor->process($parameters),
            'email' => fn() => $job->faker->email(),
            'enum' => fn(array $parameters) => $this->enumCaseProcessor->process($parameters),
            'faker' => fn(array $parameters) => $this->fakerProcessor->process($job, $parameters),
            'filter' => fn(array $parameters) => $this->filterProcessor->process($parameters),
            'filterOnce'
                => fn(array $parameters)
                => $this->filterProcessor->processOnce($job, $parameters),
            'futureDate' => fn(array $parameters) => $this->futureDateProcessor->process($parameters),
            'name' => fn() => $job->faker->name(),
            'not' => fn(array $parameters) => !$parameters[0],
            'pad' => fn(array $parameters) => $this->padProcessor->process($parameters),
            'parent' => fn() => $context['parent'] ?? null,
            'password' => fn() => $job->faker->password(),
            'passwordHash' => fn(array $parameters) => password_hash($parameters[0], PASSWORD_DEFAULT),
            'question' => fn() => rtrim($job->faker->sentence(20), '. ') . '?',
            'random' => fn(array $parameters) => $this->randomProcessor->process($job, $parameters),
            'text'
                => fn()

                => '<p>'
                    . implode('</p><p>', $job->faker->paragraphs($job->faker->numberBetween(1, 5)))
                    . '</p>',
            'title' => fn() => rtrim($job->faker->sentence(), '. '),
            'uniqueFaker'
                => fn(array $parameters)
                => $this->fakerProcessor->processUnique($job, $parameters),
            'uniqueInt' => fn() => $this->uniqueInt++,
            'word' => fn() => rtrim($job->faker->word(), '. '),
        ];

        return $branching
            + array_map(
                fn(\Closure $function)
                    => fn(array $parameters)
                    => $function(array_map($evaluate, $parameters)),
                $evaluated
            );
    }
}
