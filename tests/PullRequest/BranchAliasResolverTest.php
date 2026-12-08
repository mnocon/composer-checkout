<?php declare(strict_types=1);

namespace MarekNocon\ComposerCheckout\Tests\PullRequest;

use MarekNocon\ComposerCheckout\PullRequest\BranchAliasResolver;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(BranchAliasResolver::class)]
final class BranchAliasResolverTest extends TestCase
{
    /**
     * @param array<string, mixed> $composerJson
     */
    #[DataProvider('provideResolvable')]
    public function testResolve(
        string $targetBranch,
        array $composerJson,
        string $expectedAlias
    ): void {
        self::assertSame($expectedAlias, BranchAliasResolver::resolve($targetBranch, $composerJson));
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>, string}>
     */
    public static function provideResolvable(): iterable
    {
        yield 'version branch' => ['4.6', [], '4.6.x-dev'];
        yield 'version branch wins over branch-alias' => ['4.6', ['extra' => ['branch-alias' => ['dev-main' => '5.0.x-dev']]], '4.6.x-dev'];
        yield 'named branch uses branch-alias' => ['main', ['extra' => ['branch-alias' => ['dev-main' => '6.0.x-dev']]], '6.0.x-dev'];
    }

    /**
     * @param array<string, mixed> $composerJson
     */
    #[DataProvider('provideUnresolvable')]
    public function testResolveThrowsWithoutBranchAlias(array $composerJson): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Could not determine branch alias');

        BranchAliasResolver::resolve('main', $composerJson);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function provideUnresolvable(): iterable
    {
        yield 'no extra' => [[]];
        yield 'no branch-alias' => [['extra' => ['symfony' => []]]];
        yield 'empty branch-alias' => [['extra' => ['branch-alias' => []]]];
    }
}
