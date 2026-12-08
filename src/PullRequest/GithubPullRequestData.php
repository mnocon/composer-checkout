<?php declare(strict_types=1);

namespace MarekNocon\ComposerCheckout\PullRequest;

class GithubPullRequestData
{
    /** @var string */
    public $owner;

    /** @var string */
    public $package;

    /** @var string */
    public $id;

    public function __construct(
        string $owner,
        string $package,
        string $id
    ) {
        $this->owner = $owner;
        $this->package = $package;
        $this->id = $id;
    }

    public static function fromUrl(string $pullRequestUrl): GithubPullRequestData
    {
        $matches = [];
        if (!preg_match('/.*github.com\/(.*)\/(.*)\/pull\/(\d+).*/', $pullRequestUrl, $matches)) {
            throw new \RuntimeException(sprintf(
                '"%s" is not a GitHub Pull Request URL. Example: https://github.com/symfony/symfony/pull/41105',
                $pullRequestUrl
            ));
        }

        return new self($matches[1], $matches[2], $matches[3]);
    }

    /**
     * @param string[] $pullRequestUrls
     *
     * @return array<string, GithubPullRequestData> keyed by the first URL given for each Pull Request
     */
    public static function uniqueFromUrls(array $pullRequestUrls): array
    {
        $pullRequests = [];
        $seen = [];
        foreach ($pullRequestUrls as $pullRequestUrl) {
            $pullRequest = self::fromUrl($pullRequestUrl);
            $key = strtolower(sprintf('%s/%s#%s', $pullRequest->owner, $pullRequest->package, $pullRequest->id));
            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $pullRequests[$pullRequestUrl] = $pullRequest;
        }

        return $pullRequests;
    }
}
