<?php

namespace App\Services;

class SiteContentService
{
    /**
     * Retrieve the homepage content payload.
     *
     * Phase 1 serves defaults from config/site_content.php.
     * Phase 2 CMS overrides stored in the database can be returned by
     * resolveOverrides() to merge cleanly onto the default contract.
     */
    public function getHomeContent(): array
    {
        $defaults = config('site_content', []);
        $overrides = $this->resolveOverrides();

        if ($overrides === []) {
            return $defaults;
        }

        return array_replace_recursive($defaults, $overrides);
    }

    /**
     * Extension point for Phase 2 CMS database overrides.
     */
    protected function resolveOverrides(): array
    {
        return [];
    }
}
