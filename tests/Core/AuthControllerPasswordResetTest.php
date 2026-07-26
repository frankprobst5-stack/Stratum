<?php

declare(strict_types=1);

namespace Tests\Core;

use Stratum\Modules\Users\AuthController;
use Stratum\Modules\Users\AuthService;
use Stratum\Modules\Users\PasswordResetService;
use Tests\TestCase;

final class AuthControllerPasswordResetTest extends TestCase
{
    private const OLD_PASSWORD = 'Old-Password-123!';
    private const NEW_PASSWORD = 'New-Password-456!';

    protected function tearDown(): void
    {
        $this->db->execute('DELETE FROM ' . $this->db->table('password_resets') . ' WHERE 1=1');

        parent::tearDown();
    }

    public function testResetPasswordChangesPasswordAndConsumesToken(): void
    {
        $user = $this->createUser(['password' => self::OLD_PASSWORD]);
        $token = (new PasswordResetService($this->db))->createToken((int) $user['id']);

        $controller = new AuthController($this->app);
        $csrf = $this->app->session->csrfToken();

        $request = $this->makeRequest('POST', '/reset-password', body: [
            '_csrf' => $csrf,
            'token' => $token,
            'password' => self::NEW_PASSWORD,
            'password_confirm' => self::NEW_PASSWORD,
        ]);

        $response = $controller->resetPassword($request);

        $this->assertSame(200, $response->status());

        // Old password no longer works, new one does — the real proof the
        // hash was actually updated, not just that the controller returned 200.
        $authService = new AuthService($this->db);
        $this->assertNull($authService->findByCredentials($user['username'], self::OLD_PASSWORD));
        $this->assertNotNull($authService->findByCredentials($user['username'], self::NEW_PASSWORD));

        // The token is single-use — a second attempt with the same link must fail.
        $reuseRequest = $this->makeRequest('POST', '/reset-password', body: [
            '_csrf' => $csrf,
            'token' => $token,
            'password' => 'Another-Password-789!',
            'password_confirm' => 'Another-Password-789!',
        ]);
        $reuseResponse = $controller->resetPassword($reuseRequest);

        $this->assertSame(422, $reuseResponse->status());
    }

    public function testResetPasswordRejectsMismatchedConfirmation(): void
    {
        $user = $this->createUser(['password' => self::OLD_PASSWORD]);
        $token = (new PasswordResetService($this->db))->createToken((int) $user['id']);

        $controller = new AuthController($this->app);
        $csrf = $this->app->session->csrfToken();

        $request = $this->makeRequest('POST', '/reset-password', body: [
            '_csrf' => $csrf,
            'token' => $token,
            'password' => self::NEW_PASSWORD,
            'password_confirm' => 'Something-Else-999!',
        ]);

        $response = $controller->resetPassword($request);

        $this->assertSame(422, $response->status());

        $authService = new AuthService($this->db);
        $this->assertNotNull($authService->findByCredentials($user['username'], self::OLD_PASSWORD));
    }

    public function testResetPasswordRejectsInvalidToken(): void
    {
        $controller = new AuthController($this->app);
        $csrf = $this->app->session->csrfToken();

        $request = $this->makeRequest('POST', '/reset-password', body: [
            '_csrf' => $csrf,
            'token' => bin2hex(random_bytes(32)),
            'password' => self::NEW_PASSWORD,
            'password_confirm' => self::NEW_PASSWORD,
        ]);

        $response = $controller->resetPassword($request);

        $this->assertSame(422, $response->status());
    }

    public function testSendResetLinkGivesSameResponseForUnknownEmail(): void
    {
        $controller = new AuthController($this->app);
        $csrf = $this->app->session->csrfToken();

        $request = $this->makeRequest('POST', '/forgot-password', body: [
            '_csrf' => $csrf,
            'email' => 'definitely-not-a-real-account@example.test',
        ]);

        $response = $controller->sendResetLink($request);

        // No user-enumeration leak — an unknown email still gets a 200
        // "check your email" response, not a 404/error that would reveal
        // the address isn't registered.
        $this->assertSame(200, $response->status());
    }
}
