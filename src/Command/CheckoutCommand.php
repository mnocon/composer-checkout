<?php declare(strict_types=1);

namespace MarekNocon\ComposerCheckout\Command;

use MarekNocon\ComposerCheckout\Composer\RequireOptions;
use MarekNocon\ComposerCheckout\PullRequest\BranchAliasResolver;
use MarekNocon\ComposerCheckout\PullRequest\ComposerPullRequestData;
use MarekNocon\ComposerCheckout\PullRequest\DuplicatePackageGuard;
use MarekNocon\ComposerCheckout\PullRequest\GithubPullRequestData;
use MarekNocon\ComposerCheckout\PullRequest\JsonReader;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class CheckoutCommand extends BaseCommand
{
    private RequireOptions $requireOptions;

    protected function configure(): void
    {
        parent::configure();
        $this->setName('checkout');
        $this->setHelp(
            'Adds the branch from given GitHub Pull Request as a Composer dependency.' . PHP_EOL .
            'Accepts the same options as `composer require`, which it runs under the hood.'
        );

        $this->requireOptions = RequireOptions::fromRequireCommand();
        foreach ($this->requireOptions->getOptions() as $option) {
            $this->getDefinition()->addOption($option);
        }
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $pullRequests = [];
        foreach ($this->getPullRequests($input) as $pullRequestUrl => $githubPullRequest) {
            $pullRequests[$pullRequestUrl] = $this->extractDataFromPullRequest($githubPullRequest);
        }

        // Validate everything before composer.json is touched.
        DuplicatePackageGuard::assertUnique($pullRequests);

        $packages = [];
        foreach ($pullRequests as $pullRequest) {
            $packages[] = sprintf('%s:dev-%s as %s', $pullRequest->packageName, $pullRequest->branchName, $pullRequest->branchAlias);
        }

        if ($input->getOption('dry-run')) {
            $this->printDryRun($pullRequests, $packages, $output);

            return 0;
        }

        foreach ($pullRequests as $pullRequest) {
            $output->writeln(sprintf('Checking out dependency: %s:dev-%s as %s', $pullRequest->packageName, $pullRequest->branchName, $pullRequest->branchAlias));
            $this->addRepository($pullRequest->repositoryUrl, $output);
        }

        // Scripts (e.g. Symfony's auto-scripts) run once, as part of `require`, unless the global --no-scripts is given.
        $requireInput = new ArrayInput(['packages' => $packages] + $this->requireOptions->forward($input));
        $requireInput->setInteractive($input->isInteractive());

        return $this->getApplication()->get('require')->run($requireInput, $output);
    }

    /**
     * @param array<string, ComposerPullRequestData> $pullRequests
     * @param string[] $packages
     */
    private function printDryRun(
        array $pullRequests,
        array $packages,
        OutputInterface $output
    ): void {
        $output->writeln('<info>Dry run: composer.json is left untouched.</info>');
        $output->writeln('Would add VCS repositories:');
        foreach ($pullRequests as $pullRequest) {
            $output->writeln(sprintf('  - %s', $pullRequest->repositoryUrl));
        }
        $output->writeln('Would require:');
        foreach ($packages as $package) {
            $output->writeln(sprintf('  - %s', $package));
        }
    }

    private function addRepository(
        string $repositoryUrl,
        OutputInterface $output
    ): void {
        $input = new ArrayInput([
            'setting-key' => uniqid('repositories.', false),
            'setting-value' => ['vcs', $repositoryUrl],
        ]);

        if ($this->getApplication()->get('config')->run($input, $output)) {
            throw new \RuntimeException('Something wrong happened when adding repository');
        }
    }

    private function extractDataFromPullRequest(GithubPullRequestData $pullRequestData): ComposerPullRequestData
    {
        $pullRequestUrl = sprintf(
            'https://api.github.com/repos/%s/%s/pulls/%s',
            $pullRequestData->owner,
            $pullRequestData->package,
            $pullRequestData->id
        );
        $pullRequestDetails = $this->getJson($pullRequestUrl);

        $targetBranch = JsonReader::string($pullRequestDetails, 'base.ref', $pullRequestUrl);

        $composerJsonUrl = sprintf(
            'https://api.github.com/repos/%s/%s/contents/composer.json?ref=%s',
            $pullRequestData->owner,
            $pullRequestData->package,
            $targetBranch
        );
        $composerJsonFile = $this->getJson($composerJsonUrl, ['http' => ['header' => ['Accept: application/vnd.github.v3.raw']]]);

        return new ComposerPullRequestData(
            JsonReader::string($pullRequestDetails, 'head.ref', $pullRequestUrl),
            BranchAliasResolver::resolve($targetBranch, $composerJsonFile),
            JsonReader::string($pullRequestDetails, 'head.repo.html_url', $pullRequestUrl),
            JsonReader::string($composerJsonFile, 'name', $composerJsonUrl)
        );
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return array<mixed>
     */
    private function getJson(
        string $url,
        array $options = []
    ): array {
        $data = json_decode((string) $this->getDownloader()->get($url, $options)->getBody(), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            throw new \RuntimeException(sprintf('Unexpected response from %s: JSON object expected', $url));
        }

        return $data;
    }
}
