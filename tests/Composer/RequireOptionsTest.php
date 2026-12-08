<?php declare(strict_types=1);

namespace MarekNocon\ComposerCheckout\Tests\Composer;

use MarekNocon\ComposerCheckout\Composer\RequireOptions;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputDefinition;

#[CoversClass(RequireOptions::class)]
final class RequireOptionsTest extends TestCase
{
    public function testMirrorsRequireCommandOptions(): void
    {
        $names = array_map(static function ($option): string {
            return $option->getName();
        }, RequireOptions::fromRequireCommand()->getOptions());

        foreach (['dev', 'dry-run', 'no-update', 'prefer-source', 'update-with-all-dependencies', 'ignore-platform-req'] as $expected) {
            self::assertContains($expected, $names);
        }
    }

    public function testKeepsLegacyPreferSourceShortcut(): void
    {
        $definition = $this->definition();

        self::assertSame('s', $definition->getOption('prefer-source')->getShortcut());
        self::assertFalse($definition->getOption('prefer-source')->acceptValue(), '-s must not swallow the Pull Request URL');
    }

    /**
     * @param string[] $argv
     * @param array<string, mixed> $expected
     */
    #[DataProvider('provideForward')]
    public function testForwardsOnlyOptionsTheUserSet(
        array $argv,
        array $expected
    ): void {
        $requireOptions = RequireOptions::fromRequireCommand();
        $input = new ArgvInput(array_merge(['composer'], $argv), $this->definition());

        self::assertSame($expected, $requireOptions->forward($input));
        self::assertSame(['https://github.com/ibexa/core/pull/1'], $input->getArgument('pullRequestUrls'));
    }

    /**
     * @return iterable<string, array{string[], array<string, mixed>}>
     */
    public static function provideForward(): iterable
    {
        $url = 'https://github.com/ibexa/core/pull/1';

        yield 'nothing set' => [[$url], []];
        yield '-s before the URL' => [['-s', $url], ['--prefer-source' => true]];
        yield '--prefer-source after the URL' => [[$url, '--prefer-source'], ['--prefer-source' => true]];
        yield 'flags, shortcut and value options' => [
            [$url, '--dev', '-W', '--ignore-platform-req=ext-intl', '--audit-format=json'],
            [
                '--dev' => true,
                '--audit-format' => 'json',
                '--update-with-all-dependencies' => true,
                '--ignore-platform-req' => ['ext-intl'],
            ],
        ];
    }

    private function definition(): InputDefinition
    {
        $definition = new InputDefinition([new InputArgument('pullRequestUrls', InputArgument::IS_ARRAY)]);
        $definition->addOptions(RequireOptions::fromRequireCommand()->getOptions());

        return $definition;
    }
}
