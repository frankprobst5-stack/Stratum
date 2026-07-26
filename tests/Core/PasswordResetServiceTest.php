<?php

declare(strict_types=1);

namespace Tests\Core;

use Stratum\Modules\Users\PasswordResetService;
use Tests\TestCase;

final class PasswordResetServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        $this->db->execute('DELETE FROM ' . $this->db->table('password_resets') . ' WHERE 1=1');

        parent::tearDown();
    }

    public function testCreatedTokenResolvesToItsUser(): void
    {
        $user = $this->createUser();
        $service = new PasswordResetService($this->db);

        $token = $service->createToken((int) $user['id']);
        $match = $service->findValidByToken($token);

        $this->assertNotNull($match);
        $this->assertSame((int) $user['id'], $match['user_id']);
    }

    public function testWrongTokenDoesNotResolve(): void
    {
        $user = $this->createUser();
        $service = new PasswordResetService($this->db);
        $service->createToken((int) $user['id']);

        $match = $service->findValidByToken(bin2hex(random_bytes(32)));

        $this->assertNull($match);
    }

    public function testExpiredTokenDoesNotResolve(): void
    {
        $user = $this->createUser();
        $service = new PasswordResetService($this->db);
        $token = $service->createToken((int) $user['id']);

        // Backdate expires_at directly — the service's own TTL is a fixed
        // 60 minutes, so this is the only way to exercise the "expired"
        // branch without actually waiting an hour.
        $this->db->execute(
            'UPDATE ' . $this->db->table('password_resets') . "
             SET expires_at = :expired WHERE user_id = :user_id",
            ['expired' => date('Y-m-d H:i:s', time() - 60), 'user_id' => (int) $user['id']]
        );

        $match = $service->findValidByToken($token);

        $this->assertNull($match);
    }

    public function testUsedTokenCannotBeReused(): void
    {
        $user = $this->createUser();
        $service = new PasswordResetService($this->db);
        $token = $service->createToken((int) $user['id']);

        $match = $service->findValidByToken($token);
        $this->assertNotNull($match);
        $service->markUsed($match['id']);

        $this->assertNull($service->findValidByToken($token));
    }

    public function testRequestingANewTokenInvalidatesTheOldOne(): void
    {
        $user = $this->createUser();
        $service = new PasswordResetService($this->db);

        $firstToken = $service->createToken((int) $user['id']);
        $secondToken = $service->createToken((int) $user['id']);

        $this->assertNull($service->findValidByToken($firstToken));
        $this->assertNotNull($service->findValidByToken($secondToken));
    }
}
