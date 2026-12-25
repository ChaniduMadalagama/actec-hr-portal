<?php

namespace App\Services;

class SiteContentService
{
    public function all(): array
    {
        return $this->getHomeContent();
    }

    public function getHomeContent(): array
    {
        $defaults = config('site_content', []);
        $overrides = $this->resolveOverrides();

        if ($overrides === []) {
            return $defaults;
        }

        return array_replace_recursive($defaults, $overrides);
    }

    public function getServiceBySlug(?string $slug): array
    {
        $items = $this->getHomeContent()['services']['items'] ?? [];
        if ($slug !== null && $slug !== '') {
            foreach ($items as $item) {
                if (($item['slug'] ?? '') === $slug) {
                    return $item;
                }
            }
        }

        return $items[0] ?? [];
    }

    public function getProjectBySlug(?string $slug): array
    {
        $items = $this->getHomeContent()['projects']['items'] ?? [];
        if ($slug !== null && $slug !== '') {
            foreach ($items as $item) {
                if (($item['slug'] ?? '') === $slug) {
                    return $item;
                }
            }
        }

        return $items[0] ?? [];
    }

    public function getTeamMemberBySlug(?string $slug): array
    {
        $items = $this->getHomeContent()['team']['items'] ?? [];
        if ($slug !== null && $slug !== '') {
            foreach ($items as $item) {
                if (($item['slug'] ?? '') === $slug) {
                    return $item;
                }
            }
        }

        return $items[0] ?? [];
    }

    /**
     * Phase 2 extension hook: return database-stored CMS overrides keyed by section.
     */
    protected function resolveOverrides(): array
    {
        return [];
    }
}
