<?php declare(strict_types=1);

namespace MarekNocon\ComposerCheckout\Command;

use Composer\Command\BaseCommand as ComposerBaseCommand;
use Composer\Script\ScriptEvents;
use Composer\Util\HttpDownloader;
use MarekNocon\ComposerCheckout\PullRequest\GithubPullRequestData;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

abstract class BaseCommand extends ComposerBaseCommand
{
    private ?HttpDownloader $downloader = null;

    protected function configure(): void
    {
        $this->addArgument('pullRequestUrls', InputArgument::IS_ARRAY, 'Link to GitHub Pull Requests, e.g. https://github.com/symfony/symfony/pull/41105');
    }

    protected function interact(
        InputInterface $input,
        OutputInterface $output
    ): void {
        if (!empty($input->getArgument('pullRequestUrls'))) {
            return;
        }

        $io = new SymfonyStyle($input, $output);

        $numberOfPullRequests = $io->ask('Please enter the number of Pull Requests', '1', static function ($number) {
            if (!is_numeric($number) || $number < 1) {
                throw new \RuntimeException('Positive integer expected.');
            }

            return (int) $number;
        });

        $pullRequestUrls = [];
        for ($i = 0; $i < $numberOfPullRequests; ++$i) {
            $pullRequestUrls[] = $io->ask('Link to Pull Request', null, static function ($answer) {
                if (!is_string($answer) || strpos($answer, 'github.com') === false) {
                    throw new \RuntimeException(
                        'Link to Pull Request on GitHub expected. Example: https://github.com/symfony/symfony/pull/41105'
                    );
                }

                return $answer;
            });
        }

        $input->setArgument('pullRequestUrls', $pullRequestUrls);
    }

    /**
     * Parses the Pull Request URLs given as arguments. The same Pull Request given more than once
     * (e.g. ".../pull/1" and ".../pull/1/files") is kept only once.
     *
     * @return array<string, GithubPullRequestData> keyed by the URL as given
     */
    protected function getPullRequests(InputInterface $input): array
    {
        /** @var string[] $pullRequestUrls */
        $pullRequestUrls = $input->getArgument('pullRequestUrls');

        return GithubPullRequestData::uniqueFromUrls($pullRequestUrls);
    }

    /**
     * Fires the post-install-cmd event like `composer install` does: scripts defined in composer.json
     * run, plugin listeners (e.g. Symfony Flex) are notified, and a project without such scripts is fine.
     * Honours the global --no-scripts option.
     */
    protected function dispatchPostInstallScripts(): void
    {
        $exitCode = $this->requireComposer()
            ->getEventDispatcher()
            ->dispatchScript(ScriptEvents::POST_INSTALL_CMD, true);

        if ($exitCode !== 0) {
            throw new \RuntimeException(sprintf('post-install-cmd scripts failed with exit code %d', $exitCode));
        }
    }

    protected function getDownloader(): HttpDownloader
    {
        if ($this->downloader === null) {
            $this->downloader = new HttpDownloader($this->getIO(), $this->requireComposer()->getConfig());
        }

        return $this->downloader;
    }
}
