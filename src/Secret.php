<?php

declare(strict_types=1);

namespace EugeneErg\AssertEnv;

use Closure;
use JsonSerializable;
use Override;
use SensitiveParameter;

/**
 * A password or a token. It is told only to the one who asks for it by reveal(); a dump, a log or JSON gets stars,
 * and it cannot be serialized.
 */
final readonly class Secret implements JsonSerializable
{
    private const string STARS = '********';

    /** @var Closure(): string var_export() and a cast to an array read private properties, but not what a closure holds */
    private Closure $value;

    public function __construct(#[SensitiveParameter] string $value)
    {
        $this->value = static fn(): string => $value;
    }

    /** @return array{value: string} */
    public function __debugInfo(): array
    {
        return ['value' => self::STARS];
    }

    public function reveal(): string
    {
        return ($this->value)();
    }

    /** Whether it is the same, in a time that does not tell how much of it is. */
    public function matches(#[SensitiveParameter] string $value): bool
    {
        return hash_equals($this->reveal(), $value);
    }

    #[Override]
    public function jsonSerialize(): string
    {
        return self::STARS;
    }
}
