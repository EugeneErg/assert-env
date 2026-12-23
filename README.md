# eugene-erg/assert-env

Settings from the environment by [eugene-erg/assert](https://github.com/EugeneErg/Assert). A class says which variables it takes, of what types and within what limits; everything that is wrong is told at once; secrets do not get into logs.

```bash
composer require eugene-erg/assert-env
```

PHP 8.3+, no framework.

## Settings

```php
use EugeneErg\Assert\Attributes as A;
use EugeneErg\AssertEnv\{Environment, Secret};

final readonly class LanguageSettings
{
    public function __construct(
        #[A\From('INTERNAL_TOKEN')] public Secret $token,
        #[A\From('ACTIVE_LANGUAGES_DAYS'), A\Between(1, 365)] public int $days = 30,
        #[A\From('ACTIVE_LANGUAGES_SHARE')] public float $share = 0.01,
    ) {}
}

$settings = (new Environment(getenv()))->hydrate(LanguageSettings::class);
```

- **Text becomes the type of its parameter**, by the rules of [assert-http](https://github.com/EugeneErg/assert-http) for a request: `"5"` an int, `"true"` and `"1"` true, a value of a backed enum its case. `#[Decoded(Json::class)]` reads a list.
- **An empty variable is as good as none**: the default is taken, and where there is no default, `INTERNAL_TOKEN must exist`.
- **Only the variables a class names are read.** The rest of the environment is not its business.

`hydrate()` throws a `ValidationException` with all that is wrong in the class. `violations()` tells it for several classes and builds nothing:

```php
$environment->violations(LanguageSettings::class, DatabaseSettings::class);
// INTERNAL_TOKEN must exist
// ACTIVE_LANGUAGES_DAYS must be greater than or equal to 1 and less than or equal to 365
// DATABASE_DSN must exist
```

`data()` gives the data of a class before it is built: for a container that builds it.

## Secrets

`Secret` shows stars in `var_dump()`, `print_r()`, `var_export()` and JSON, and cannot be serialized. The value is told by `reveal()`; `matches()` compares it with a given one in a time that does not help to guess it. `Environment` does not dump its values either.

A password in a parameter of the type `string` is a string like any other: nothing hides it.

## What it does not do

It does not read `.env` files: load them before, by a package of your choice, and give the variables here.

## Development

```bash
composer check   # code style, PHPStan at the highest level, tests, mutation tests
```
