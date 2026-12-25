<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SiteContentService
{
    public const CACHE_KEY = 'kck_public_site_content_v2';
    private const CONTENT_PATH = 'cms/site_content.json';
    private const INQUIRIES_PATH = 'cms/inquiries.json';

    public function all(): array
    {
        return $this->getHomeContent();
    }

    public function getHomeContent(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function (): array {
            $defaults = config('site_content', []);
            $overrides = $this->resolveOverrides();

            if ($overrides === []) {
                return $defaults;
            }

            return $this->mergeContent($defaults, $overrides);
        });
    }

    public function saveOverrides(array $incoming): array
    {
        $currentOverrides = $this->resolveOverrides();
        $mergedOverrides = $this->mergeContent($currentOverrides, $incoming);
        $mergedOverrides = $this->normalizeSlugs($mergedOverrides);

        $this->writeJsonAtomically(self::CONTENT_PATH, [
            'updated_at' => now()->toIso8601String(),
            'data' => $mergedOverrides,
        ]);

        Cache::forget(self::CACHE_KEY);

        return $this->getHomeContent();
    }

    public function resetSection(?string $section = null): array
    {
        if ($section === null || $section === '' || $section === 'all') {
            Storage::disk('local')->delete(self::CONTENT_PATH);
        } else {
            $overrides = $this->resolveOverrides();
            unset($overrides[$section]);
            $this->writeJsonAtomically(self::CONTENT_PATH, [
                'updated_at' => now()->toIso8601String(),
                'data' => $overrides,
            ]);
        }

        Cache::forget(self::CACHE_KEY);

        return $this->getHomeContent();
    }

    public function getLastUpdatedAt(): ?string
    {
        if (!Storage::disk('local')->exists(self::CONTENT_PATH)) {
            return null;
        }

        $decoded = json_decode((string) Storage::disk('local')->get(self::CONTENT_PATH), true);

        return is_array($decoded) ? ($decoded['updated_at'] ?? null) : null;
    }

    public function getInquiries(): array
    {
        if (!Storage::disk('local')->exists(self::INQUIRIES_PATH)) {
            return [];
        }

        $decoded = json_decode((string) Storage::disk('local')->get(self::INQUIRIES_PATH), true);

        return is_array($decoded) ? $decoded : [];
    }

    public function addInquiry(array $payload): array
    {
        $inquiries = $this->getInquiries();
        $entry = [
            'id' => (string) Str::uuid(),
            'name' => trim((string) ($payload['name'] ?? 'Website Visitor')),
            'phone' => trim((string) ($payload['phone'] ?? '')),
            'email' => trim((string) ($payload['email'] ?? '')),
            'subject' => trim((string) ($payload['subject'] ?? $payload['service'] ?? 'General Inquiry')),
            'message' => trim((string) ($payload['message'] ?? '')),
            'source_page' => trim((string) ($payload['source_page'] ?? '/')),
            'status' => 'new',
            'created_at' => now()->setTimezone('Asia/Colombo')->format('Y-m-d H:i'),
        ];

        array_unshift($inquiries, $entry);
        $inquiries = array_slice($inquiries, 0, 300);
        $this->writeJsonAtomically(self::INQUIRIES_PATH, $inquiries);

        return $entry;
    }

    public function updateInquiryStatus(string $id, string $status): bool
    {
        $inquiries = $this->getInquiries();
        $found = false;
        foreach ($inquiries as &$item) {
            if (($item['id'] ?? '') === $id) {
                $item['status'] = $status;
                $found = true;
                break;
            }
        }
        unset($item);

        if ($found) {
            $this->writeJsonAtomically(self::INQUIRIES_PATH, $inquiries);
        }

        return $found;
    }

    public function deleteInquiry(string $id): bool
    {
        $inquiries = $this->getInquiries();
        $filtered = array_values(array_filter($inquiries, fn ($i) => ($i['id'] ?? '') !== $id));
        if (count($filtered) === count($inquiries)) {
            return false;
        }

        $this->writeJsonAtomically(self::INQUIRIES_PATH, $filtered);

        return true;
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

    protected function resolveOverrides(): array
    {
        if (!Storage::disk('local')->exists(self::CONTENT_PATH)) {
            return [];
        }

        $decoded = json_decode((string) Storage::disk('local')->get(self::CONTENT_PATH), true);
        if (!is_array($decoded)) {
            return [];
        }

        return isset($decoded['data']) && is_array($decoded['data']) ? $decoded['data'] : $decoded;
    }

    /**
     * Associative maps merge recursively; sequential lists replace wholesale so deletions persist.
     */
    private function mergeContent(array $base, array $overrides): array
    {
        foreach ($overrides as $key => $value) {
            if (is_array($value) && isset($base[$key]) && is_array($base[$key])) {
                if (array_is_list($value) || array_is_list($base[$key])) {
                    $base[$key] = array_values($value);
                } else {
                    $base[$key] = $this->mergeContent($base[$key], $value);
                }
            } else {
                $base[$key] = $value;
            }
        }

        return $base;
    }

    private function normalizeSlugs(array $data): array
    {
        foreach (['services' => 'title', 'projects' => 'title', 'team' => 'name'] as $section => $labelKey) {
            if (!isset($data[$section]['items']) || !is_array($data[$section]['items'])) {
                continue;
            }
            foreach ($data[$section]['items'] as $idx => &$item) {
                if (!is_array($item)) {
                    continue;
                }
                $rawSlug = trim((string) ($item['slug'] ?? ''));
                if ($rawSlug === '') {
                    $fallback = (string) ($item[$labelKey] ?? ($section . '-' . ($idx + 1)));
                    $rawSlug = Str::slug($fallback);
                } else {
                    $rawSlug = Str::slug($rawSlug);
                }
                $item['slug'] = $rawSlug !== '' ? $rawSlug : ($section . '-' . ($idx + 1));
            }
            unset($item);
        }

        return $data;
    }

    private function writeJsonAtomically(string $relativePath, array $payload): void
    {
        $disk = Storage::disk('local');
        $dir = dirname($relativePath);
        if (!$disk->exists($dir)) {
            $disk->makeDirectory($dir);
        }

        $fullPath = $disk->path($relativePath);
        $tmpPath = $fullPath . '.' . Str::random(8) . '.tmp';
        file_put_contents($tmpPath, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX);
        rename($tmpPath, $fullPath);
    }
}
