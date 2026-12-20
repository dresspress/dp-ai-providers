<?php

declare(strict_types=1);

namespace DressPress\AiProviders\Providers;

require_once __DIR__ . '/PlaceholderRegistry.php';

/**
 * Factory for managing custom connector instances mapped to static placeholder classes.
 *
 * @since 1.0.0
 */
final class ProviderFactory
{
    /**
     * Map of instance IDs to assigned placeholder class names.
     *
     * @var array<string, string>
     */
    private static array $classMap = [];

    /**
     * Number of assigned placeholders.
     *
     * @var int
     */
    private static int $assignedCount = 0;

    /**
     * Map a custom connector instance to a static placeholder class and register its configuration.
     *
     * @param array $instance Custom connector instance data.
     * @return string|null Assigned placeholder class name, or null on failure/exceeding limit.
     */
    public static function make(array $instance): ?string
    {
        $id = $instance['id'] ?? null;
        if (!$id) {
            return null;
        }

        // If this instance was already mapped to a class, reuse it.
        if (isset(self::$classMap[$id])) {
            return self::$classMap[$id];
        }

        // We only support up to 10 custom providers.
        if (self::$assignedCount >= 10) {
            return null;
        }

        $index = self::$assignedCount + 1;
        $className = __NAMESPACE__ . '\\CustomPlaceholder' . $index;

        self::$assignedCount++;
        self::$classMap[$id] = $className;

        // Bind the dynamic configurations to the static placeholder class.
        PlaceholderRegistry::bind($className, $instance);

        return $className;
    }
}
