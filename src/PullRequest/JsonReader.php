<?php declare(strict_types=1);

namespace MarekNocon\ComposerCheckout\PullRequest;

/**
 * Reads values from decoded GitHub API responses, failing with a readable message when they are missing.
 */
final class JsonReader
{
    /**
     * @param array<mixed> $data
     */
    public static function string(
        array $data,
        string $path,
        string $source
    ): string {
        $value = $data;
        foreach (explode('.', $path) as $key) {
            if (!is_array($value) || !array_key_exists($key, $value)) {
                throw new \RuntimeException(sprintf('Unexpected response from %s: "%s" is missing', $source, $path));
            }
            $value = $value[$key];
        }

        if (!is_string($value)) {
            throw new \RuntimeException(sprintf('Unexpected response from %s: "%s" is not a string', $source, $path));
        }

        return $value;
    }
}
