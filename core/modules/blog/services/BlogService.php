<?php

declare(strict_types=1);

namespace Stratum\Modules\Blog;

use Stratum\Core\Database;

final class BlogService
{
    public function __construct(private readonly Database $db)
    {
    }

    /** Immediate-publish, unlike Articles — no moderation concern was raised for personal blog posts. */
    public function create(int $userId, string $title, string $body): int
    {
        $now = date('Y-m-d H:i:s');

        return (int) $this->db->insert('blog_posts', [
            'user_id' => $userId,
            'title' => $title,
            'body' => $body,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->fetchOne(
            'SELECT * FROM ' . $this->db->table('blog_posts') . ' WHERE id = :id AND deleted_at IS NULL',
            ['id' => $id]
        );
    }

    /**
     * One card per contributing user, their most recent post only —
     * backs the public /blogs aggregator page (Contribution Cards Part
     * 3, "Rule A"), same window-function shape every other module's
     * listLatestPerContributor() already uses.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listLatestPerContributor(int $limit = 20): array
    {
        $table = $this->db->table('blog_posts');

        return $this->db->fetchAll(
            "SELECT * FROM (
                SELECT b.*, ROW_NUMBER() OVER (PARTITION BY user_id ORDER BY created_at DESC) AS rn
                FROM {$table} b
                WHERE deleted_at IS NULL
             ) ranked
             WHERE rn = 1
             ORDER BY created_at DESC
             LIMIT " . max(1, $limit)
        );
    }
}
