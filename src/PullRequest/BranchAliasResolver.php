<?php declare(strict_types=1);

namespace MarekNocon\ComposerCheckout\PullRequest;

final class BranchAliasResolver
{
    /**
     * @param array<mixed> $composerJson composer.json of the Pull Request's target branch
     */
    public static function resolve(
        string $targetBranch,
        array $composerJson
    ): string {
        $matches = [];
        if (preg_match('/^(\d+)\.(\d+)$/', $targetBranch, $matches)) {
            return sprintf('%s.%s.x-dev', $matches[1], $matches[2]);
        }

        $extra = $composerJson['extra'] ?? [];
        $aliases = is_array($extra) ? $extra['branch-alias'] ?? [] : [];
        if (!is_array($aliases) || $aliases === []) {
            throw new \RuntimeException(sprintf(
                'Could not determine branch alias: target branch "%s" is not a version number and composer.json has no extra.branch-alias',
                $targetBranch
            ));
        }

        $alias = reset($aliases);
        if (!is_string($alias)) {
            throw new \RuntimeException('Could not determine branch alias: extra.branch-alias contains a non-string value');
        }

        return $alias;
    }
}
