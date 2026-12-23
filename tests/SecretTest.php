<?php

declare(strict_types=1);

namespace EugeneErg\AssertEnv\Tests;

use EugeneErg\AssertEnv\Secret;
use Exception;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Secret::class)]
final class SecretTest extends TestCase
{
    public function testItIsToldOnlyWhenAsked(): void
    {
        $secret = new Secret('abc');

        self::assertSame('abc', $secret->reveal());
        self::assertTrue($secret->matches('abc'));
        self::assertFalse($secret->matches('abd'));
    }

    public function testItGetsIntoNoLog(): void
    {
        $secret = new Secret('abc');
        ob_start();
        var_dump($secret);
        $dump = (string) ob_get_clean();

        foreach ([$dump, print_r($secret, true), var_export($secret, true), json_encode(['token' => $secret])] as $text) {
            self::assertStringNotContainsString('abc', (string) $text);
        }

        self::assertStringContainsString('********', $dump);
        self::assertSame('{"token":"********"}', json_encode(['token' => $secret]));
        self::assertStringNotContainsString('abc', (string) new Exception('failed'));
    }

    public function testItIsNotSerialized(): void
    {
        $this->expectException(Exception::class);
        serialize(new Secret('abc'));
    }
}
