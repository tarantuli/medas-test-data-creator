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
        private readonly Processors\Between         $betweenProcessor,
        private readonly Processors\Chance          $chanceProcessor,
        private readonly Processors\Create          $createProcessor,
        private readonly Processors\DateProcessor   $dateProcessor,
        private readonly Processors\Filter          $filterProcessor,
        private readonly Processors\FutureDate      $futureDateProcessor,
        private readonly Processors\IfProcessor     $ifProcessor,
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
        $evaluate = fn(mixed $parameter): mixed => $valueProcessor->process($job, $parameter, $context);

        // Branching functions evaluate only the parameters of the branch they choose, so a create() in a branch that
        // isn't taken creates nothing
        return match ($function) {
            'chance' => $this->chanceProcessor->process($parameters, $evaluate),
            'if' => $this->ifProcessor->process($parameters, $evaluate),
            'switch' => $this->switchProcessor->process($parameters, $evaluate),
            default => $this->applyEagerFunction($job, $function, array_map($evaluate, $parameters), $context),
        };
    }

    private function applyEagerFunction(Job $job, string $function, array $parameters, array $context): mixed
    {
        return match ($function) {
            'between' => $this->betweenProcessor->process($parameters),
            'create' => $this->createProcessor->process($job, $parameters),
            'createArray' => $this->createProcessor->processArray($job, $parameters),
            'date' => $this->dateProcessor->process($parameters),
            'email' => $job->faker->email(),
            'filter' => $this->filterProcessor->process($parameters),
            'futureDate' => $this->futureDateProcessor->process($parameters),
            'name' => $job->faker->name(),
            'not' => !$parameters[0],
            'parent' => $context['parent'] ?? null,
            'password' => $job->faker->password(),
            'passwordHash' => password_hash($parameters[0], PASSWORD_DEFAULT),
            'question' => rtrim($job->faker->sentence(20), '. ') . '?',
            'random' => $job->faker->randomElement($parameters[0]),
            'text' => '<p>'
                . implode('</p><p>', $job->faker->paragraphs($job->faker->numberBetween(1, 5)))
                . '</p>',

            'title' => rtrim($job->faker->sentence(), '. '),
            'uniqueInt' => $this->uniqueInt++,
            'word' => rtrim($job->faker->word(), '. '),
            default => throw new Exceptions\UnknownFunctionName($function),
        };
    }
}
