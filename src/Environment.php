<?php

declare(strict_types=1);

namespace EugeneErg\AssertEnv;

use EugeneErg\Assert\Assert;
use EugeneErg\Assert\ValidationException;
use EugeneErg\Assert\Violation;
use EugeneErg\AssertHttp\Input;
use EugeneErg\AssertHttp\UnreadableInput;
use SensitiveParameter;

/**
 * Reads the settings of a class from variables of the environment, by the keys and the attributes of Assert:
 *
 *     (new Environment(getenv()))->hydrate(LanguageSettings::class);
 *
 * Variables are text, so a string is made of the type its parameter takes, as in a request: "5" an int, "true" a bool.
 * An empty variable is as good as none.
 */
final readonly class Environment
{
    /** @var array<array-key, string> */
    private array $variables;

    /** @param array<array-key, mixed> $variables what getenv() gives, or $_ENV: only text is taken */
    public function __construct(#[SensitiveParameter] array $variables)
    {
        $texts = [];

        foreach ($variables as $name => $value) {
            if (\is_string($value) && $value !== '') {
                $texts[$name] = $value;
            }
        }

        $this->variables = $texts;
    }

    /** @return array{variables: int} the values may be secrets */
    public function __debugInfo(): array
    {
        return ['variables' => \count($this->variables)];
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     *
     * @throws ValidationException with everything that is wrong, not only what was met first
     */
    public function hydrate(string $class): object
    {
        return Assert::hydrate($class, $this->data($class));
    }

    /**
     * What is wrong with the variables of the classes; nothing is built.
     *
     * @param class-string ...$classes
     *
     * @return list<Violation>
     */
    public function violations(string ...$classes): array
    {
        $violations = [];

        foreach ($classes as $class) {
            [$data, $unreadable] = $this->read($class);
            $violations = [...$violations, ...array_values($unreadable), ...self::wrong($class, $data, $unreadable)];
        }

        return $violations;
    }

    /**
     * The data Assert::hydrate() makes an object of the class of: only the variables it takes, each of its type.
     *
     * @param class-string $class
     *
     * @return array<array-key, mixed>
     *
     * @throws ValidationException when a variable of #[Decoded] is not in its format
     */
    public function data(string $class): array
    {
        [$data, $unreadable] = $this->read($class);

        return $unreadable === [] ? $data : throw new ValidationException([...array_values($unreadable), ...self::wrong($class, $data, $unreadable)]);
    }

    /**
     * What is wrong with the data, apart from the variables that cannot be read: those are there, though not in the data.
     *
     * @param class-string                $class
     * @param array<array-key, mixed>     $data
     * @param array<array-key, Violation> $unreadable
     *
     * @return array<int, Violation>
     */
    private static function wrong(string $class, array $data, array $unreadable): array
    {
        return array_filter(Assert::inspect($class, $data)->violations, static fn(Violation $violation): bool => !isset($unreadable[$violation->path[0] ?? '']));
    }

    /**
     * @param class-string $class
     *
     * @return array{array<array-key, mixed>, array<array-key, Violation>} the data, and what is wrong with the variables
     *                                                                     which cannot be read, by their names
     */
    private function read(string $class): array
    {
        $data = [];
        $unreadable = [];

        foreach (Assert::parameters($class) as $parameter) {
            $name = $parameter->key;
            $text = $this->variables[$name] ?? null;

            if ($text === null) {
                continue;
            }

            if (\in_array(Secret::class, $parameter->classes, true)) {
                $data[$name] = new Secret($text);

                continue;
            }

            try { // one by one, to know which it is that cannot be read
                $data += (new Input(body: [$name => $text], textual: true))->data($class);
            } catch (UnreadableInput $exception) {
                $unreadable[$name] = new Violation('unreadable', [$name], "{$name} cannot be read. {$exception->getMessage()}");
            }
        }

        return [$data, $unreadable];
    }
}
