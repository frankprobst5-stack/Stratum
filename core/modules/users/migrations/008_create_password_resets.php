<?php

declare(strict_types=1);

use Stratum\Core\Database;
use Stratum\Core\Migration;

/**
 * Password reset tokens. Same "store only the hash" posture as
 * 007_create_api_tokens.php's api_tokens table — the raw token is only
 * ever in the emailed link, never at rest. expires_at + used_at (rather
 * than deleting on use) keeps a short audit trail of what happened to
 * each token without needing a separate log.
 */
return new class implements Migration {
    public function up(Database $db): void
    {
        $db->execute('
            CREATE TABLE ' . $db->table('password_resets') . ' (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT UNSIGNED NOT NULL,
                token_hash CHAR(64) NOT NULL,
                created_at DATETIME NOT NULL,
                expires_at DATETIME NOT NULL,
                used_at DATETIME NULL,
                UNIQUE KEY uniq_password_resets_hash (token_hash),
                KEY idx_password_resets_user (user_id),
                CONSTRAINT fk_password_resets_user FOREIGN KEY (user_id)
                    REFERENCES ' . $db->table('users') . ' (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ');
    }

    public function down(Database $db): void
    {
        $db->execute('DROP TABLE IF EXISTS ' . $db->table('password_resets'));
    }
};
