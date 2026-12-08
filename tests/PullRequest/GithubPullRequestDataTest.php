<?php declare(strict_types=1);

namespace MarekNocon\ComposerCheckout\Tests\PullRequest;

use MarekNocon\ComposerCheckout\PullRequest\GithubPullRequestData;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(GithubPullRequestData::class)]
final class GithubPullRequestDataTest extends TestCase
{
    #[DataProvider('provideForTestFromUrl')]
    public function testFromUrl(
        string $pullRequestUrl,
        GithubPullRequestData $expectedData
    ): void {
        self::assertEquals($expectedData, GithubPullRequestData::fromUrl($pullRequestUrl));
    }

    /**
     * @return iterable<array{string, GithubPullRequestData}>
     */
    public static function provideForTestFromUrl(): iterable
    {
        yield ['https://github.com/ezsystems/ezplatform-admin-ui/pull/1747', new GithubPullRequestData('ezsystems', 'ezplatform-admin-ui', '1747')];
        yield ['https://github.com/ezsystems/ezplatform-admin-ui/pull/1747/files', new GithubPullRequestData('ezsystems', 'ezplatform-admin-ui', '1747')];
        yield ['https://github.com/ezsystems/ezplatform-admin-ui/pull/1747/checks', new GithubPullRequestData('ezsystems', 'ezplatform-admin-ui', '1747')];
        yield ['https://github.com/ezsystems/ezplatform-admin-ui/pull/1747/commits', new GithubPullRequestData('ezsystems', 'ezplatform-admin-ui', '1747')];
        yield ['https://github.com/ibexa/docker/pull/3', new GithubPullRequestData('ibexa', 'docker', '3')];
        yield ['https://github.com/ibexa/docker/pull/3/', new GithubPullRequestData('ibexa', 'docker', '3')];
    }

    public function testFromUrlRejectsNonPullRequestUrls(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('is not a GitHub Pull Request URL');

        GithubPullRequestData::fromUrl('https://github.com/ibexa/core/issues/1');
    }

    public function testUniqueFromUrlsDropsRepeatedPullRequests(): void
    {
        $pullRequests = GithubPullRequestData::uniqueFromUrls([
            'https://github.com/ibexa/core/pull/1',
            'https://github.com/ibexa/admin-ui/pull/1',
            'https://github.com/ibexa/core/pull/1/files',
            'https://github.com/Ibexa/Core/pull/1',
            'https://github.com/ibexa/core/pull/2',
        ]);

        self::assertEquals([
            'https://github.com/ibexa/core/pull/1' => new GithubPullRequestData('ibexa', 'core', '1'),
            'https://github.com/ibexa/admin-ui/pull/1' => new GithubPullRequestData('ibexa', 'admin-ui', '1'),
            'https://github.com/ibexa/core/pull/2' => new GithubPullRequestData('ibexa', 'core', '2'),
        ], $pullRequests);
    }
}
