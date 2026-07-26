<?php

declare(strict_types=1);

namespace Stratum\Modules\Users;

use Stratum\Core\ApiRateLimiter;
use Stratum\Core\App;
use Stratum\Core\Mailer;
use Stratum\Core\Request;
use Stratum\Core\Response;

final class AuthController
{
    /** Deliberately generous — the limiter exists to stop scripted abuse of the mail-sending endpoint, not to trip up a real member who mistypes their email once or twice. */
    private const RESET_REQUESTS_PER_MINUTE = 5;

    public function __construct(private readonly App $app)
    {
    }

    public function showLogin(Request $request): Response
    {
        if ($this->app->auth->check()) {
            return Response::redirect('/');
        }

        $content = $this->app->templates->render('users', 'login', [
            'error' => null,
            'notice' => null,
            'csrfToken' => $this->app->session->csrfToken(),
        ]);

        return Response::html($this->app->renderPage($content, $request));
    }

    public function login(Request $request): Response
    {
        if (!$this->app->session->verifyCsrf($request->input('_csrf'))) {
            return Response::html('Invalid request.', 400);
        }

        $login = (string) $request->input('login', '');
        $password = (string) $request->input('password', '');

        if ($this->app->auth->attempt($login, $password, $request->ip())) {
            return Response::redirect('/');
        }

        $content = $this->app->templates->render('users', 'login', [
            'error' => 'Invalid credentials.',
            'notice' => null,
            'csrfToken' => $this->app->session->csrfToken(),
        ]);

        return Response::html($this->app->renderPage($content, $request), 401);
    }

    public function logout(Request $request): Response
    {
        if (!$this->app->session->verifyCsrf($request->input('_csrf'))) {
            return Response::html('Invalid request.', 400);
        }

        $this->app->auth->logout();

        return Response::redirect('/');
    }

    public function showForgotPassword(Request $request): Response
    {
        $content = $this->app->templates->render('users', 'forgot-password', [
            'sent' => false,
            'csrfToken' => $this->app->session->csrfToken(),
        ]);

        return Response::html($this->app->renderPage($content, $request));
    }

    /**
     * Always shows the same "check your email" result whether or not the
     * address matches an account — revealing which emails are registered
     * is exactly what this endpoint must not leak. Rate-limited by IP
     * (reusing the existing REST API limiter, generic by design) since
     * it's the one public action in this app that triggers an outbound
     * email per request — worth throttling even though it doesn't touch
     * anything as sensitive as a login attempt.
     */
    public function sendResetLink(Request $request): Response
    {
        if (!$this->app->session->verifyCsrf($request->input('_csrf'))) {
            return Response::html('Invalid request.', 400);
        }

        $limiter = new ApiRateLimiter($this->app->db);
        if (!$limiter->tooManyRequests('pwreset:' . $request->ip(), self::RESET_REQUESTS_PER_MINUTE)) {
            $email = trim((string) $request->input('email', ''));
            $auth = new AuthService($this->app->db);
            $user = $email !== '' ? $auth->findByEmail($email) : null;

            if ($user !== null) {
                $resets = new PasswordResetService($this->app->db);
                $token = $resets->createToken((int) $user['id']);
                $link = $request->baseUrl() . '/reset-password?token=' . $token;

                (new Mailer($this->app->config))->send(
                    (string) $user['email'],
                    'Reset your password',
                    "Someone requested a password reset for your account.\n\n"
                        . "Reset your password: {$link}\n\n"
                        . "This link expires in 60 minutes. If you didn't request this, you can ignore this email."
                );
            }
        }

        $content = $this->app->templates->render('users', 'forgot-password', [
            'sent' => true,
            'csrfToken' => $this->app->session->csrfToken(),
        ]);

        return Response::html($this->app->renderPage($content, $request));
    }

    public function showResetForm(Request $request): Response
    {
        $token = (string) $request->query('token', '');
        $valid = $token !== '' && (new PasswordResetService($this->app->db))->findValidByToken($token) !== null;

        $content = $this->app->templates->render('users', 'reset-password', [
            'token' => $token,
            'valid' => $valid,
            'error' => null,
            'csrfToken' => $this->app->session->csrfToken(),
        ]);

        return Response::html($this->app->renderPage($content, $request));
    }

    public function resetPassword(Request $request): Response
    {
        if (!$this->app->session->verifyCsrf($request->input('_csrf'))) {
            return Response::html('Invalid request.', 400);
        }

        $token = (string) $request->input('token', '');
        $password = (string) $request->input('password', '');
        $confirm = (string) $request->input('password_confirm', '');

        $resets = new PasswordResetService($this->app->db);
        $match = $token !== '' ? $resets->findValidByToken($token) : null;

        $error = null;
        if ($match === null) {
            $error = 'This reset link is invalid or has expired.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters.';
        } elseif ($password !== $confirm) {
            $error = "Passwords don't match.";
        }

        if ($error !== null) {
            $content = $this->app->templates->render('users', 'reset-password', [
                'token' => $token,
                'valid' => $match !== null,
                'error' => $error,
                'csrfToken' => $this->app->session->csrfToken(),
            ]);

            return Response::html($this->app->renderPage($content, $request), 422);
        }

        $auth = new AuthService($this->app->db);
        $auth->updatePasswordHash($match['user_id'], password_hash($password, PASSWORD_ARGON2ID));
        $resets->markUsed($match['id']);

        $content = $this->app->templates->render('users', 'login', [
            'error' => null,
            'notice' => 'Password updated. Log in with your new password.',
            'csrfToken' => $this->app->session->csrfToken(),
        ]);

        return Response::html($this->app->renderPage($content, $request));
    }
}
