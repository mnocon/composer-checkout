<?php declare(strict_types=1);

namespace MarekNocon\ComposerCheckout\PullRequest;

final class DuplicatePackageGuard
{
    /**
     * Throws when two different Pull Requests point at the same Composer package:
     * only one branch of a package can be required at a time.
     *
     * @param array<string, ComposerPullRequestData> $pullRequests keyed by Pull Request URL
     */
    public static function assertUnique(array $pullRequests): void
    {
        $urlsByPackage = [];
        foreach ($pullRequests as $url => $pullRequest) {
            $urlsByPackage[$pullRequest->packageName][] = $url;
        }

        $duplicates = array_filter($urlsByPackage, static function (array $urls): bool {
            return count($urls) > 1;
        });

        if ($duplicates === []) {
            return;
        }

        $lines = [];
        foreach ($duplicates as $packageName => $urls) {
            $lines[] = sprintf('%s: %s', $packageName, implode(', ', $urls));
        }

        throw new \RuntimeException(sprintf(
            "Only one Pull Request per package can be checked out. These Pull Requests target the same package:\n%s",
            implode("\n", $lines)
        ));
    }
}
