<?php declare(strict_types=1);

namespace MarekNocon\ComposerCheckout\Tests\PullRequest;

use MarekNocon\ComposerCheckout\PullRequest\ComposerPullRequestData;
use MarekNocon\ComposerCheckout\PullRequest\DuplicatePackageGuard;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(DuplicatePackageGuard::class)]
final class DuplicatePackageGuardTest extends TestCase
{
    public function testAcceptsDifferentPackages(): void
    {
        $this->expectNotToPerformAssertions();

        DuplicatePackageGuard::assertUnique([
            'https://github.com/ibexa/core/pull/1' => $this->pullRequest('ibexa/core', 'fix-a'),
            'https://github.com/ibexa/admin-ui/pull/2' => $this->pullRequest('ibexa/admin-ui', 'fix-b'),
        ]);
    }

    public function testRejectsTwoPullRequestsForTheSamePackage(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('ibexa/core: https://github.com/ibexa/core/pull/1, https://github.com/ibexa/core/pull/2');

        DuplicatePackageGuard::assertUnique([
            'https://github.com/ibexa/core/pull/1' => $this->pullRequest('ibexa/core', 'fix-a'),
            'https://github.com/ibexa/admin-ui/pull/3' => $this->pullRequest('ibexa/admin-ui', 'fix-c'),
            'https://github.com/ibexa/core/pull/2' => $this->pullRequest('ibexa/core', 'fix-b'),
        ]);
    }

    private function pullRequest(
        string $packageName,
        string $branchName
    ): ComposerPullRequestData {
        return new ComposerPullRequestData($branchName, '5.0.x-dev', 'https://github.com/someone/fork', $packageName);
    }
}
