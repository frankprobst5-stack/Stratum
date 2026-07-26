<?php

declare(strict_types=1);

use Stratum\Core\Database;
use Stratum\Core\Migration;

/**
 * Profile Micro-blog (v2), Contribution Cards Part 3c — deliberately no
 * categories table, unlike every other content module: a personal blog
 * belongs entirely to one user, not organized by admin-managed topics.
 * ON DELETE CASCADE on user_id (not SET NULL, unlike video/downloads/
 * links' uploader columns) — an orphaned "my blog" post with no owner
 * has no meaningful identity the way an orphaned video/download still
 * does; in practice this app only ever soft-deletes users anyway, so
 * this is defense-in-depth rather than a behavior anyone will observe.
 */
return new class implements Migration {
    public function up(Database $db): void
    {
        $db->execute('
            CREATE TABLE ' . $db->table('blog_posts') . ' (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT UNSIGNED NOT NULL,
                title VARCHAR(191) NOT NULL,
                body TEXT NOT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                deleted_at DATETIME NULL,
                KEY idx_blog_posts_user (user_id),
                CONSTRAINT fk_blog_posts_user FOREIGN KEY (user_id)
                    REFERENCES ' . $db->table('users') . ' (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ');
    }

    public function down(Database $db): void
    {
        $db->execute('DROP TABLE IF EXISTS ' . $db->table('blog_posts'));
    }
};
