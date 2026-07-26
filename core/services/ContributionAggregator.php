<?php

declare(strict_types=1);

namespace Stratum\Core;

/**
 * Builds a member's "My Contributions" cards — one section per module,
 * newest first — for the profile page (drafts included) and the public
 * wall (drafts excluded). Same "compute live, no cached index" posture
 * as AccountExportService, and deliberately mirrors its architecture:
 * raw SQL against each module's own tables, gated by
 * ModuleManager::isEnabled(), rather than depending on each module's own
 * service class — core code can't import a module's namespace (confirmed
 * by grep, zero core/services/*.php file does), only the reverse, so
 * this can't construct a VideoService/ClassifiedsService/etc. directly
 * even though those classes now have their own equivalent
 * listRecentForUser() methods a module's own controller can call
 * independently.
 *
 * gallery_albums and downloads_files have no author column of their
 * own — same gap AccountExportService's own docblock already notes —
 * so both are joined to the child row (gallery_photos/downloads_versions)
 * that recorded the *original* uploader, not just any contributor.
 */
final class ContributionAggregator
{
    private const LIMIT_PER_MODULE = 10;

    public function __construct(
        private readonly Database $db,
        private readonly ModuleManager $modules
    ) {
    }

    /**
     * @return array<string, array<int, array{title: string, url: ?string, date: string, timeAgo: string, thumbnailUrl: ?string, statusLabel: ?string, creator: array{username: string, avatarUrl: ?string}}>>
     *     keyed by module ('video', 'classifieds', 'downloads', 'articles', 'links', 'gallery'); a module with zero
     *     contributions for this user is simply absent from the result, not present as an empty array. Every item's
     *     'creator' is identical (this whole call is scoped to one user) — fetched once, not re-joined per row.
     *     'timeAgo' is pre-formatted here (not left for the template to compute) — templates in this app only ever
     *     receive display-ready strings, never call service classes directly.
     */
    public function forUser(int $userId, bool $publishedOnly = false): array
    {
        $sections = [
            'video' => $this->modules->isEnabled('video') ? $this->videos($userId) : [],
            'classifieds' => $this->modules->isEnabled('classifieds') ? $this->classifieds($userId) : [],
            'downloads' => $this->modules->isEnabled('downloads') ? $this->downloads($userId) : [],
            'articles' => $this->modules->isEnabled('articles') ? $this->articles($userId, $publishedOnly) : [],
            'links' => $this->modules->isEnabled('links') ? $this->links($userId) : [],
            'gallery' => $this->modules->isEnabled('gallery') ? $this->gallery($userId) : [],
            'blog' => $this->modules->isEnabled('blog') ? $this->blog($userId) : [],
        ];

        $sections = array_filter($sections, static fn (array $rows): bool => $rows !== []);
        if ($sections === []) {
            return [];
        }

        $creator = $this->creatorFor($userId);

        return array_map(
            static fn (array $rows): array => array_map(
                static fn (array $item): array => $item + ['creator' => $creator, 'timeAgo' => TimeAgo::format($item['date'])],
                $rows
            ),
            $sections
        );
    }

    /** @return array{username: string, avatarUrl: ?string} */
    private function creatorFor(int $userId): array
    {
        $row = $this->db->fetchOne(
            'SELECT username, avatar_url FROM ' . $this->db->table('users') . ' WHERE id = :id',
            ['id' => $userId]
        );

        return [
            'username' => $row['username'] ?? 'Unknown',
            'avatarUrl' => $row['avatar_url'] ?? null,
        ];
    }

    /** YouTube videos get a real thumbnail via YouTube's own predictable image URL; native uploads render text-only — no thumbnail column exists on `videos` (see docs/roadmap.md's Contribution Cards entry). */
    private function videos(int $userId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT * FROM ' . $this->db->table('videos') . '
             WHERE uploader_id = :uploader_id AND deleted_at IS NULL
             ORDER BY created_at DESC LIMIT ' . self::LIMIT_PER_MODULE,
            ['uploader_id' => $userId]
        );

        return array_map(static fn (array $v): array => [
            'title' => $v['title'],
            'url' => '/videos/' . $v['id'],
            'date' => $v['created_at'],
            'thumbnailUrl' => $v['source_type'] === 'youtube' && !empty($v['external_id'])
                ? 'https://img.youtube.com/vi/' . $v['external_id'] . '/mqdefault.jpg'
                : null,
            'statusLabel' => null,
        ], $rows);
    }

    private function classifieds(int $userId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT * FROM ' . $this->db->table('classifieds_listings') . '
             WHERE user_id = :user_id AND deleted_at IS NULL
             ORDER BY created_at DESC LIMIT ' . self::LIMIT_PER_MODULE,
            ['user_id' => $userId]
        );

        return array_map(static fn (array $l): array => [
            'title' => $l['title'],
            'url' => '/classifieds/listings/' . $l['id'],
            'date' => $l['created_at'],
            'thumbnailUrl' => $l['thumbnail_filename'] !== null ? '/classifieds/listings/' . $l['id'] . '/thumbnail' : null,
            'statusLabel' => $l['status'] === 'sold' ? 'Sold' : null,
            'priceLabel' => $l['price'] !== null ? '$' . number_format((float) $l['price'], 2) : 'Contact for price',
        ], $rows);
    }

    /** Files this user originally uploaded (v1 of the file, not a later added version by someone else — same "creator, not any contributor" reasoning gallery() below uses). */
    private function downloads(int $userId): array
    {
        $files = $this->db->table('downloads_files');
        $versions = $this->db->table('downloads_versions');

        $rows = $this->db->fetchAll(
            "SELECT f.* FROM {$files} f
             INNER JOIN {$versions} v ON v.file_id = f.id AND v.version_number = 1
             WHERE v.uploader_id = :uploader_id AND f.deleted_at IS NULL
             ORDER BY f.created_at DESC LIMIT " . self::LIMIT_PER_MODULE,
            ['uploader_id' => $userId]
        );

        return array_map(static fn (array $f): array => [
            'title' => $f['title'],
            'url' => '/downloads/files/' . $f['id'],
            'date' => $f['created_at'],
            'thumbnailUrl' => $f['preview_image_url'] ?? null,
            'statusLabel' => null,
        ], $rows);
    }

    /**
     * $publishedOnly mirrors ArticleService::PUBLISHED_CONDITION exactly
     * (same is_published/published_at-vs-NOW() check, not a PHP-computed
     * date — the same real timezone-mismatch bug class Site Search hit
     * once already) rather than reusing that private constant, since core
     * can't reach into the Articles module's class at all.
     */
    private function articles(int $userId, bool $publishedOnly): array
    {
        $publishedCondition = '(is_published = 1 OR (published_at IS NOT NULL AND published_at <= NOW()))';
        $where = 'author_id = :author_id AND deleted_at IS NULL';
        if ($publishedOnly) {
            $where .= ' AND ' . $publishedCondition;
        }

        $rows = $this->db->fetchAll(
            'SELECT *, ' . $publishedCondition . ' AS is_visible FROM ' . $this->db->table('articles') . "
             WHERE {$where} ORDER BY created_at DESC LIMIT " . self::LIMIT_PER_MODULE,
            ['author_id' => $userId]
        );

        return array_map(static fn (array $a): array => [
            'title' => $a['title'],
            'url' => ((int) $a['is_visible']) === 1 ? '/articles/' . $a['slug'] : null,
            'date' => $a['created_at'],
            'thumbnailUrl' => $a['featured_image_url'] ?? null,
            'statusLabel' => ((int) $a['is_visible']) === 1 ? null : 'Pending review',
            'excerpt' => $a['excerpt'] ?? null,
        ], $rows);
    }

    private function links(int $userId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT * FROM ' . $this->db->table('links') . '
             WHERE submitted_by = :submitted_by AND deleted_at IS NULL
             ORDER BY created_at DESC LIMIT ' . self::LIMIT_PER_MODULE,
            ['submitted_by' => $userId]
        );

        return array_map(static fn (array $l): array => [
            'title' => $l['title'],
            'url' => '/links/' . $l['id'] . '/visit',
            'date' => $l['created_at'],
            'thumbnailUrl' => null,
            'statusLabel' => null,
        ], $rows);
    }

    /** Albums this user originally created — inferred from whoever uploaded the album's earliest photo, same reasoning as downloads() above. */
    private function gallery(int $userId): array
    {
        $albums = $this->db->table('gallery_albums');
        $photos = $this->db->table('gallery_photos');

        $rows = $this->db->fetchAll(
            "SELECT a.*, p.id AS cover_photo_id FROM {$albums} a
             INNER JOIN {$photos} p ON p.id = (
                 SELECT p2.id FROM {$photos} p2
                 WHERE p2.album_id = a.id AND p2.deleted_at IS NULL
                 ORDER BY p2.created_at ASC, p2.id ASC LIMIT 1
             )
             WHERE p.uploader_id = :uploader_id AND a.deleted_at IS NULL
             ORDER BY a.created_at DESC LIMIT " . self::LIMIT_PER_MODULE,
            ['uploader_id' => $userId]
        );

        return array_map(static fn (array $a): array => [
            'title' => $a['title'],
            'url' => '/gallery/albums/' . $a['id'],
            'date' => $a['created_at'],
            'thumbnailUrl' => '/gallery/photos/' . $a['cover_photo_id'] . '/thumbnail',
            'statusLabel' => null,
        ], $rows);
    }

    /** No published/draft distinction — Blogs, unlike Articles, always publishes immediately (Contribution Cards Part 3c). */
    private function blog(int $userId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT * FROM ' . $this->db->table('blog_posts') . '
             WHERE user_id = :user_id AND deleted_at IS NULL
             ORDER BY created_at DESC LIMIT ' . self::LIMIT_PER_MODULE,
            ['user_id' => $userId]
        );

        $seo = new SeoService();

        return array_map(static fn (array $b): array => [
            'title' => $b['title'],
            'url' => '/blogs/' . $b['id'],
            'date' => $b['created_at'],
            'thumbnailUrl' => null,
            'statusLabel' => null,
            'excerpt' => $seo->excerpt($b['body']),
        ], $rows);
    }
}
