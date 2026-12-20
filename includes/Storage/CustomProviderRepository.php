<?php

declare(strict_types=1);

namespace DressPress\AiProviders\Storage;

/**
 * Repository for managing custom provider instances in wp_options.
 *
 * @since 1.0.0
 */
final class CustomProviderRepository
{
    /**
     * Option key for custom connector instances.
     */
    private const OPTION_KEY = 'dp_ai_custom_providers';

    /**
     * Get all custom connector instances.
     *
     * @return list<array<string, mixed>>
     */
    public function findAll(): array
    {
        $instances = get_option(self::OPTION_KEY, '[]');
        $array = is_string($instances) ? json_decode($instances, true) : (is_array($instances) ? $instances : []);
        return is_array($array) ? array_values($array) : [];
    }

    /**
     * Find a single instance by slug.
     *
     * @param string $slug Instance slug.
     * @return array|null
     */
    public function find(string $slug): ?array
    {
        $all = $this->findAll();
        foreach ($all as $instance) {
            if (isset($instance['slug']) && $instance['slug'] === $slug) {
                return $instance;
            }
        }

        return null;
    }

    /**
     * Find a single instance by ID.
     *
     * @param string $id Instance ID.
     * @return array|null
     */
    public function findById(string $id): ?array
    {
        $all = $this->findAll();
        foreach ($all as $instance) {
            if (isset($instance['id']) && $instance['id'] === $id) {
                return $instance;
            }
        }

        return null;
    }

    /**
     * Save a custom connector instance.
     *
     * @param array $instance Instance data.
     * @return bool
     */
    public function save(array $instance): bool
    {
        $slug = $instance['slug'] ?? null;
        if (empty($slug)) {
            return false;
        }

        $all = $this->findAll();
        $found = false;

        foreach ($all as $key => $existing) {
            if (isset($existing['slug']) && $existing['slug'] === $slug) {
                $all[$key] = $instance;
                $found = true;
                break;
            }
        }

        if (!$found) {
            $all[] = $instance;
        }

        return update_option(
            self::OPTION_KEY,
            array_values($all)
        );
    }

    /**
     * Delete a custom connector instance.
     *
     * @param string $slug Instance slug.
     * @return bool
     */
    public function delete(string $slug): bool
    {
        $all = $this->findAll();
        $deleted = false;

        foreach ($all as $key => $instance) {
            if (isset($instance['slug']) && $instance['slug'] === $slug) {
                unset($all[$key]);
                $deleted = true;
                break;
            }
        }

        if ($deleted) {
            return update_option(
                self::OPTION_KEY,
                array_values($all)
            );
        }

        return false;
    }
}
