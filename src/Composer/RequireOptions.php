<?php declare(strict_types=1);

namespace MarekNocon\ComposerCheckout\Composer;

use Composer\Command\RequireCommand;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

/**
 * Mirrors the options of `composer require` so that `composer checkout` accepts and forwards them.
 *
 * The list is read from the running Composer version, so options added in newer Composer releases
 * are supported automatically.
 */
final class RequireOptions
{
    /**
     * Kept for backwards compatibility: `checkout -s` used to be the way to ask for a source install.
     */
    private const SHORTCUTS = ['prefer-source' => 's'];

    /** @var InputOption[] */
    private array $options;

    /**
     * @param InputOption[] $options
     */
    public function __construct(array $options)
    {
        $this->options = $options;
    }

    public static function fromRequireCommand(): self
    {
        return self::fromDefinition((new RequireCommand())->getDefinition());
    }

    public static function fromDefinition(InputDefinition $definition): self
    {
        $options = [];
        foreach ($definition->getOptions() as $option) {
            $options[] = self::withShortcut($option);
        }

        return new self($options);
    }

    /**
     * @return InputOption[]
     */
    public function getOptions(): array
    {
        return $this->options;
    }

    /**
     * Builds `require` arguments for the options the user changed from their defaults.
     *
     * @return array<string, mixed>
     */
    public function forward(InputInterface $input): array
    {
        $arguments = [];
        foreach ($this->options as $option) {
            $value = $input->getOption($option->getName());
            if ($value !== $option->getDefault()) {
                $arguments['--' . $option->getName()] = $value;
            }
        }

        return $arguments;
    }

    private static function withShortcut(InputOption $option): InputOption
    {
        $shortcut = self::SHORTCUTS[$option->getName()] ?? null;
        if ($shortcut === null || $option->getShortcut() !== null) {
            return $option;
        }

        if ($option->isArray()) {
            $mode = InputOption::VALUE_IS_ARRAY | ($option->isValueRequired() ? InputOption::VALUE_REQUIRED : InputOption::VALUE_OPTIONAL);
        } elseif ($option->isValueRequired()) {
            $mode = InputOption::VALUE_REQUIRED;
        } elseif ($option->isValueOptional()) {
            $mode = InputOption::VALUE_OPTIONAL;
        } else {
            $mode = InputOption::VALUE_NONE;
        }

        return new InputOption(
            $option->getName(),
            $shortcut,
            $mode,
            $option->getDescription(),
            $option->acceptValue() ? $option->getDefault() : null
        );
    }
}
