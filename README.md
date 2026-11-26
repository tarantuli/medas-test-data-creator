# medas-test-data-creator

Part of the [Medas framework](https://github.com/tarantuli/medas-core).

## Description

A YAML-driven test data generator backed by `fakerphp/faker` and `medas-entity-manager`. Given a directory containing an `index.yaml` file, `YamlProcessor` reads action and definition blocks, generates entity property values (using Faker formatters, random functions, or context references), creates entities via the entity manager, and flushes them to the configured storage backend.

**YAML structure:**

An `index.yaml` file contains two top-level keys: `definitions` (reusable entity templates) and `actions` (ordered list of create/clear instructions).

**Supported action types:**

| Type     | Effect                                                 |
|----------|--------------------------------------------------------|
| `create` | Creates N entities from a named definition             |
| `clear`  | Deletes all instances of all registered entity classes |

**Value processors — functions available in property values:**

| Function           | Syntax                                                          | Returns                                                       |
|--------------------|-----------------------------------------------------------------|---------------------------------------------------------------|
| Faker formatter    | `faker(name)` / `faker(name, arg)`                              | Calls `$faker->name()` with optional argument                 |
| `between`          | `between(min, max)`                                             | Random integer in range                                       |
| `between` (biased) | `between(min, max, low-bias)` or `between(min, max, high-bias)` | Biased random integer                                         |
| `chance`           | `chance(pct, then, else?)`                                      | Returns `then` with `pct`% probability, else `else` or `null` |
| `if`               | `if(condition, then, else)`                                     | Ternary — returns `then` if condition is truthy               |
| `filter`           | `filter(Entity/Class, prop, val, ...)`                          | Returns fetched entities matching filters                     |
| `date`             | `date(offset)` / `date(fromOffset, toOffset)`                   | A medas `Date` that many days from today, or random in range  |
| `futureDate`       | `futureDate(maxDays?)`                                          | A medas `Date` from tomorrow up to `maxDays` (365) ahead      |
| `create`           | `create(DefinitionName)`                                        | Recursively creates and returns a nested entity               |
| `switch`           | `switch(pct:value, pct:value, ...)`                             | Picks one value by weight; `null` for the remaining percentage |
| `uniqueFaker`      | `uniqueFaker(name)` / `uniqueFaker(name, arg, ...)`             | As `faker`, never repeating a value within one run            |
| `concat`           | `concat(part, ...)`                                             | The parts as one string; a `null` part adds nothing           |
| `pad`              | `pad(value, width, char?)`                                      | The value left-padded to `width`, with `0` by default         |
| Context reference  | `$variableName`                                                 | Value of a named context variable from the current scope      |

Scalar coercion: `true`, `false`, `null`, and numeric strings are converted to their PHP equivalents.

`chance`, `if` and `switch` evaluate only the branch they choose, so a `create()` in a branch that isn't taken creates nothing. Every other function evaluates all its parameters first.

`concat` and `pad` take text and numbers only; anything else (an entity, an array, a boolean) is refused. Parameters are trimmed, so a part can't start or end with a space. Write a code with leading zeroes with `pad`: a parameter like `007` is a number and becomes `7`, as in `concat(CLD-, pad(uniqueInt(), 3))`.

`date` and `futureDate` count from medas' `Today`, so a date pinned with `Today::set()` in dev or test is respected. Offsets are whole days; negative ones lie in the past, and both ends of a range are included.

**YAML imports** — split large fixtures across multiple files using `import(relative/path.yaml)`. Circular imports are detected and throw `CircularImportDetected`. Paths that escape the job directory throw `ImportPathEscapesJobDirectory`.

## Usage

### Package developer context

Register the package and inject `YamlProcessor`:

```php
use Medas\TestDataCreator\TestDataCreatorPackage;

TestDataCreatorPackage::instance();
```

**Processing a fixtures directory:**

```php
use Medas\TestDataCreator\YamlProcessor;
use Medas\Core\Attributes\Service;

#[Service]
readonly class DataSeeder
{
    public function __construct(
        private YamlProcessor $processor,
    ) {}

    public function seed(string $fixturesDirectory): void
    {
        $this->processor->process($fixturesDirectory);
    }
}
```

**Example `index.yaml`:**

```yaml
locale: nl_NL

definitions:
  user:
    entity: App\Entities\User
    properties:
      name: faker(name)
      email: faker(email)
      age: between(18, 65)
      role: chance(20, admin, member)

  post:
    entity: App\Entities\Post
    properties:
      title: faker(sentence, 6)
      body: faker(paragraphs, 3)
      publishedAt: futureDate(30)
      author: create(user)

actions:
  - type: clear
    entities: all

  - type: create
    definition: user
    count: 50

  - type: create
    definition: post
    count: between(100, 200)
```

**Nested entities with children:**

```yaml
definitions:
  department:
    entity: App\Entities\Department
    properties:
      name: faker(company)
    children:
      - type: create
        definition: employee
        count: between(3, 10)
        properties:
          department: $parent

  employee:
    entity: App\Entities\Employee
    properties:
      name: faker(name)
      email: faker(email)
```

Children are created in a loop after the parent entity is created. The parent is available as `$parent` in the child's context.

**YAML imports — splitting fixtures into files:**

```yaml
# index.yaml
locale: en_GB

definitions:
  import(definitions/users.yaml)
  import(definitions/products.yaml)

actions:
  import(actions/seed.yaml)
```

Indentation of the `import()` call is preserved when the content is inlined.

**Using `filter()` to reference existing entities:**

```yaml
definitions:
  review:
    entity: App\Entities\Review
    properties:
      product: filter(App/Entities/Product, status, active)
      rating: between(1, 5)
      body: faker(paragraph)
```

`filter()` flushes pending creates first, then fetches matching entities, and returns the array. Use with `chance()` or array indexing to pick a specific one.

**Using `switch()` and `date()` for weighted values and dates:**

```yaml
definitions:
  order:
    entity: App\Entities\Order
    properties:
      status: switch(60:completed, 30:pending, 10:cancelled)
      orderDate: date(-365, 0)
      isShipped: chance(70, true, false)
      shippedAt: if($isShipped, futureDate(14), null)
```

**Application functions** — for values only the application can make, such as a number from its own sequence, implement `Medas\TestDataCreator\Interfaces\TestDataFunction` on a `#[Service]`. It is found like any other implementor, and is called by its `name()` with its parameters already evaluated. A name taken by a built-in function or by another application function is refused when the first application function is looked up.

```php
use Medas\Core\Attributes\Service;
use Medas\TestDataCreator\{Interfaces\TestDataFunction, Job};

#[Service]
readonly class SubscriptionNumberFunction implements TestDataFunction
{
    public function __construct(
        private NumberGenerator $numberGenerator,
    ) {}

    public function name(): string
    {
        return 'subscriptionNumber';
    }

    public function process(Job $job, array $parameters, array $context): mixed
    {
        return $this->numberGenerator->generate($parameters[0]->year);
    }
}
```

```yaml
      startDate: date(-400, -1)
      subscriptionNumber: subscriptionNumber($startDate)
```

### Backend user context

**Progress output** — set `printProgress: true` at the top of `index.yaml` to enable console progress lines during seeding:

```yaml
printProgress: true
locale: en_US

definitions:
  # ...
```

Each create/clear action will print its progress and a "done" confirmation to stdout.

**Faker locale** — set the `locale` key to any Faker-supported locale string (e.g. `nl_NL`, `en_US`, `de_DE`). This affects all locale-sensitive formatters like `name`, `address`, `phoneNumber`, etc.

**Entity clearing** — `type: clear` with `entities: all` deletes every entity registered in the entity manager, one class at a time, and flushes after each. Run it at the start of your `actions` list to ensure a clean slate before seeding. `entities: none` is a no-op (useful for conditional seeding scripts).
