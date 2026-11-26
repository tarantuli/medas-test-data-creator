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

| Function           | Syntax                                                          | Returns                                                        |
|--------------------|-----------------------------------------------------------------|----------------------------------------------------------------|
| `faker`            | `faker(formatter)` / `faker(formatter, arg, ...)`               | Any [Faker formatter](https://fakerphp.org/formatters/)        |
| `uniqueFaker`      | `uniqueFaker(formatter)` / `uniqueFaker(formatter, arg, ...)`   | As `faker`, never repeating a value within one run             |
| `between`          | `between(min, max)`                                             | Random integer in range                                        |
| `between` (biased) | `between(min, max, low-bias)` or `between(min, max, high-bias)` | Biased random integer                                          |
| `chance`           | `chance(pct, then, else?)`                                      | Returns `then` with `pct`% probability, else `else` or `null`  |
| `if`               | `if(condition, then, else)`                                     | Ternary — returns `then` if condition is truthy                |
| `switch`           | `switch(pct:value, pct:value, ...)`                             | Picks one value by weight; `null` for the remaining percentage |
| `not`              | `not(value)`                                                    | The boolean opposite of the value                              |
| `random`           | `random(array)`                                                 | One element of the array; an empty array is refused            |
| `filter`           | `filter(Entity/Class, prop, val, ...)`                          | The stored entities matching all the filters, as an array      |
| `filterOnce`       | `filterOnce(Entity/Class, prop, val, ...)`                      | As `filter`, queried once per run and without a flush          |
| `create`           | `create(DefinitionName)`                                        | Recursively creates and returns a nested entity                |
| `createArray`      | `createArray(DefinitionName, count)`                            | That many nested entities, as an array                         |
| `parent`           | `parent()`                                                      | The parent entity of a child, the same as `$parent`            |
| `date`             | `date(offset)` / `date(fromOffset, toOffset)`                   | A medas `Date` that many days from today, or random in range   |
| `futureDate`       | `futureDate(maxDays?)`                                          | A medas `Date` from tomorrow up to `maxDays` (365) ahead       |
| `enum`             | `enum(Enum/Class, CaseName)`                                    | The enum case of that name                                     |
| `concat`           | `concat(part, ...)`                                             | The parts as one string; a `null` part adds nothing            |
| `pad`              | `pad(value, width, char?)`                                      | The value left-padded to `width`, with `0` by default          |
| `uniqueInt`        | `uniqueInt()`                                                   | 0, 1, 2, …: the next number of a counter kept for the process  |
| `name`             | `name()`                                                        | A person's name                                                |
| `email`            | `email()`                                                       | An e-mail address                                              |
| `password`         | `password()`                                                    | A random password                                              |
| `passwordHash`     | `passwordHash(password)`                                        | The password hashed with `password_hash()`                     |
| `word`             | `word()`                                                        | One word                                                       |
| `title`            | `title()`                                                       | A sentence without its full stop                               |
| `question`         | `question()`                                                    | A sentence of about twenty words, ending in a question mark    |
| `text`             | `text()`                                                        | One to five paragraphs of HTML, each in a `<p>`                |
| Context reference  | `$name` / `$name.property.property`                             | A value from the context, or a property followed from it       |

Scalar coercion: `true`, `false` and `null` become their PHP equivalents, and a string of digits only becomes an `int`. Anything else, such as `-30` or `1.5`, stays a string until a function or the entity manager casts it; a plain YAML value (not inside a function) is typed by YAML itself.

A YAML list is passed on as it is: functions inside its items are not evaluated. Use `createArray()` or `filter()` for a list of entities.

In function parameters a backslash escapes the next character and is itself dropped, so class names are written with slashes: `filter(App/Entities/Product, ...)`, `enum(App/Entities/Status, Active)`. The `entity:` key of a definition is not a function, and takes the class name with backslashes as usual.

An enum property can also be given the backing value, such as `2` for `Manual = 2`; `enum()` makes the YAML readable and refuses a case name that doesn't exist.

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

Children are created in a loop after the parent entity is created. The parent is available as `$parent` in the child's context, and its properties through a path: `tenant: $parent.tenant` gives an order's subscriptions the order's tenant, `startDate: $parent.orderDate` its date. A context holds the values of the entity being created so far, plus `parent` for a child. A name or property that doesn't exist, or a null on the way (`$parent.tenant.name` when the tenant is null), is refused rather than giving null.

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
      product: random(filter(App/Entities/Product, status, active))
      rating: between(1, 5)
      body: faker(paragraph)
```

`filter()` flushes pending creates first, then fetches matching entities, and returns the array. Pick one with `random()` before assigning it to a relation. To filter on a relation, pass the entity, not its id: `filter(App/Entities/Product, brand, random(filter(App/Entities/Brand, name, Acme)))`. Each call flushes and queries storage again, and each flush compares every entity the entity manager tracks, so a `filter()` per created entity makes a run slow down as it grows. For entities that don't change during the run, such as seeded ones, use `filterOnce()`: it queries once per set of parameters and never flushes. What the run or a listener creates after its first call is not in its result.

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

**Progress output** — off by default; set `printProgress: true` at the top of `index.yaml` to print console progress lines during seeding:

```yaml
printProgress: true
locale: en_US

definitions:
  # ...
```

Each create/clear action will print its progress and a "done" confirmation to stdout.

**Faker locale** — set the `locale` key to any Faker-supported locale string (e.g. `nl_NL`, `en_US`, `de_DE`). This affects all locale-sensitive formatters like `name`, `address`, `phoneNumber`, etc.

**Entity clearing** — `type: clear` with `entities: all` deletes every entity registered in the entity manager, one class at a time, and flushes after each. Run it at the start of your `actions` list to ensure a clean slate before seeding. `entities: none` is a no-op (useful for conditional seeding scripts).
