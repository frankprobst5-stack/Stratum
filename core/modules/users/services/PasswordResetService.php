<?php

declare(strict_types=1);

namespace Stratum\Modules\Users;

use Stratum\Core\Database;

/**
 * Same "generate raw, store only the hash" shape as core/services/
 * ApiTokenService.php — the raw token exists only in the emailed link,
 * never at rest.
 */
final class PasswordResetService
{
    private const TOKEN_TTL_MINUTES = 60;

    public function __construct(private readonly Database $db)
    {
    }

    /**
     * Invalidates any earlier unused tokens for this user first — only
     * the most recently requested link should ever work, so an old
     * email lying around in an inbox can't reset the password after a
     * newer request superseded it.
     */
    public function createToken(int $userId): string
    {
        $this->invalidateForUser($userId);

        $raw = bin2hex(random_bytes(32));
        $now = date('Y-m-d H:i:s');

        $this->db->insert('password_resets', [
            'user_id' => $userId,
            'token_hash' => hash('sha256', $raw),
            'created_at' => $now,
            'expires_at' => date('Y-m-d H:i:s', time() + self::TOKEN_TTL_MINUTES * 60),
            'used_at' => null,
        ]);

        return $raw;
    }

    /** @return array{id: int, user_id: int}|null */
    public function findValidByToken(string $rawToken): ?array
    {
        $row = $this->db->fetchOne(
            'SELECT id, user_id FROM ' . $this->db->table('password_resets') . '
             WHERE token_hash = :hash AND used_at IS NULL AND expires_at > :now',
            ['hash' => hash('sha256', $rawToken), 'now' => date('Y-m-d H:i:s')]
        );

        return $row !== null ? ['id' => (int) $row['id'], 'user_id' => (int) $row['user_id']] : null;
    }

    public function markUsed(int $id): void
    {
        $this->db->execute(
            'UPDATE ' . $this->db->table('password_resets') . ' SET used_at = :now WHERE id = :id',
            ['now' => date('Y-m-d H:i:s'), 'id' => $id]
        );
    }

    private function invalidateForUser(int $userId): void
    {
        $this->db->execute(
            'UPDATE ' . $this->db->table('password_resets') . '
             SET used_at = :now WHERE user_id = :user_id AND used_at IS NULL',
            ['now' => date('Y-m-d H:i:s'), 'user_id' => $userId]
        );
    }
}
