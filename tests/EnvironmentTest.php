<?php

declare(strict_types=1);

namespace EugeneErg\AssertEnv\Tests;

use EugeneErg\Assert\Attributes as A;
use EugeneErg\Assert\ValidationException;
use EugeneErg\Assert\Violation;
use EugeneErg\AssertEnv\Environment;
use EugeneErg\AssertEnv\Secret;
use EugeneErg\AssertHttp\Attributes\Decoded;
use EugeneErg\AssertHttp\Formats\Json;
use PHPUnit\Framework\Attributes\CoversNamespace;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversNamespace('EugeneErg\AssertEnv')]
final class EnvironmentTest extends TestCase
{
    public function testTextBecomesTheTypeOfItsParameter(): void
    {
        $settings = (new Environment([
            'TOKEN' => 'abc', 'DAYS' => '5', 'SHARE' => '0.5', 'DEBUG' => 'true', 'MODE' => 'fast', 'NAME' => '007', 'PATH' => '/bin',
        ]))->hydrate(Settings::class);

        self::assertSame('abc', $settings->token->reveal());
        self::assertSame([5, 0.5, true, Mode::Fast, '007'], [$settings->days, $settings->share, $settings->debug, $settings->mode, $settings->name]);
    }

    public function testAnEmptyVariableIsNone(): void
    {
        $settings = (new Environment(['TOKEN' => 'abc', 'DAYS' => '', 'NAME' => '', 'SHARE' => 1, 0 => 'x']))->hydrate(Settings::class);
        self::assertSame([30, null, 0.01], [$settings->days, $settings->name, $settings->share]);

        self::assertSame(['TOKEN must exist'], self::messages((new Environment(['TOKEN' => '']))->violations(Settings::class)));
    }

    public function testEverythingWrongIsToldAtOnce(): void
    {
        $environment = new Environment(['DAYS' => '500', 'SHARE' => 'many', 'LIST' => '{']);

        self::assertSame([
            'TOKEN must exist',
            'DAYS must be greater than or equal to 1 and less than or equal to 365',
            'SHARE must be of type int|float, string given',
            'DSN must exist',
        ], self::messages($environment->violations(Settings::class, Database::class)));

        $this->expectException(ValidationException::class);
        $environment->hydrate(Settings::class);
    }

    public function testAVariableOfAFormat(): void
    {
        self::assertSame(['a', 'b'], (new Environment(['LIST' => '["a","b"]', 'SIZE' => '2', 'WIDTH' => '3']))->hydrate(Listed::class)->list);

        $broken = new Environment(['LIST' => '{"password']);
        $violations = $broken->violations(Listed::class, Database::class);
        self::assertSame(['LIST cannot be read. Not JSON: Control character error, possibly incorrectly encoded', 'SIZE must exist', 'WIDTH must exist', 'DSN must exist'], self::messages($violations));
        self::assertSame(['LIST'], $violations[0]->path ?? null);

        $failure = null;

        try {
            (new Environment(['LIST' => '{', 'OTHER' => '[']))->hydrate(Listed::class);
        } catch (ValidationException $exception) {
            $failure = $exception;
        }

        self::assertSame([['LIST'], ['OTHER'], ['SIZE'], ['WIDTH']], array_map(static fn(Violation $violation): array => $violation->path, $failure->violations ?? []));
    }

    public function testASecretMayBeLeftOut(): void
    {
        self::assertNull((new Environment([]))->hydrate(Optional::class)->token);
        self::assertSame('x', (new Environment(['TOKEN' => 'x']))->hydrate(Optional::class)->token?->reveal());
    }

    public function testTheValuesAreNotDumped(): void
    {
        $environment = new Environment(['TOKEN' => 'abc', 'DAYS' => '7']);

        self::assertStringNotContainsString('abc', print_r($environment, true));
        self::assertStringContainsString('[variables] => 2', print_r($environment, true));
        self::assertStringNotContainsString('abc', print_r($environment->data(Settings::class), true));
        self::assertSame(['TOKEN', 'DAYS'], array_keys($environment->data(Settings::class)));
    }

    /**
     * @param list<Violation> $violations
     *
     * @return list<string>
     */
    private static function messages(array $violations): array
    {
        return array_column($violations, 'message');
    }
}

enum Mode: string
{
    case Fast = 'fast';
    case Slow = 'slow';
}
final readonly class Settings
{
    public function __construct(
        #[A\From('TOKEN')]
        public Secret $token,
        #[A\From('DAYS'), A\Between(1, 365)]
        public int $days = 30,
        #[A\From('SHARE')]
        public float $share = 0.01,
        #[A\From('DEBUG')]
        public bool $debug = false,
        #[A\From('MODE')]
        public Mode $mode = Mode::Slow,
        #[A\From('NAME')]
        public ?string $name = null,
    ) {}
}
final readonly class Database
{
    public function __construct(#[A\From('DSN')] public string $dsn) {}
}
final readonly class Listed
{
    /**
     * @param list<string> $list
     * @param list<string> $other
     */
    public function __construct(
        #[A\From('LIST'), A\Each(new A\Type('string')), Decoded(Json::class)]
        public array $list,
        #[A\From('SIZE')]
        public int $size,
        #[A\From('WIDTH')]
        public int $width,
        #[A\From('OTHER'), A\Each(new A\Type('string')), Decoded(Json::class)]
        public array $other = [],
    ) {}
}
final readonly class Optional
{
    public function __construct(#[A\From('TOKEN')] public ?Secret $token = null) {}
}
