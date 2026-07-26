<?php

declare(strict_types=1);

namespace Stratum\Modules\Users;

use Stratum\Core\AccountExportService;
use Stratum\Core\ApiTokenService;
use Stratum\Core\App;
use Stratum\Core\ContributionAggregator;
use Stratum\Core\FileUploadValidator;
use Stratum\Core\ImageThumbnailer;
use Stratum\Core\Request;
use Stratum\Core\Response;
use Stratum\Modules\Articles\ArticleService;
use Stratum\Modules\Classifieds\ClassifiedsService;
use Stratum\Modules\Downloads\DownloadService;
use Stratum\Modules\Links\LinkService;
use Stratum\Modules\Video\VideoService;

final class ProfileController
{
    /** A face crop, not a banner — generous but bounded, matching the same reasoning SettingsController's MAX_BANNER_SIZE uses. */
    private const MAX_AVATAR_SIZE = 3 * 1024 * 1024; // 3MB

    /** @var array<string, string> detected MIME type => stored file extension — unused beyond validation, since ImageThumbnailer always re-encodes to JPEG regardless of source format (see uploadAvatar()). */
    private const ALLOWED_AVATAR_MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function __construct(private readonly App $app)
    {
    }

    public function show(Request $request): Response
    {
        if (!$this->app->auth->check()) {
            return Response::redirect('/login');
        }

        $user = $this->app->auth->user();
        $userId = (int) $user['id'];
        $authService = new AuthService($this->app->db);
        $modules = $this->app->modules;

        // One-time reveal: a freshly-created token's raw value is flashed
        // into the session by createToken() below, read here, then
        // immediately cleared — so it survives exactly one page load
        // (this one) and can never be retrieved again, even by refreshing.
        $newToken = $this->app->session->get('flash_new_api_token');
        $this->app->session->remove('flash_new_api_token');

        // Each quick-add section is null (and skipped entirely by the
        // template) when its module is disabled or, for articles, the
        // user lacks the capability — same "isEnabled gate, not a
        // `requires` edge" posture ArticleController::show() already
        // uses for its own optional cross-module sections.
        $quickAdd = [
            'video' => $modules->isEnabled('video')
                ? ['categories' => (new VideoService($this->app->db, $this->app->rootDir . '/storage/uploads/video'))->listCategories()]
                : null,
            'classifieds' => $modules->isEnabled('classifieds')
                ? ['categories' => (new ClassifiedsService($this->app->db, $this->app->rootDir . '/storage/uploads/classifieds'))->listCategories()]
                : null,
            'downloads' => $modules->isEnabled('downloads')
                ? ['categories' => (new DownloadService($this->app->db, $this->app->rootDir . '/storage/uploads/downloads'))->listCategories()]
                : null,
            'links' => $modules->isEnabled('links')
                ? ['categories' => (new LinkService($this->app->db))->listCategories()]
                : null,
            'gallery' => $modules->isEnabled('gallery') ? [] : null,
            'articles' => $modules->isEnabled('articles') && $this->app->auth->can('articles.create')
                ? ['categories' => (new ArticleService($this->app->db))->listCategories()]
                : null,
            'blog' => $modules->isEnabled('blog') && $this->app->auth->can('blogs.create') ? [] : null,
        ];

        $content = $this->app->templates->render('users', 'profile', [
            'user' => $user,
            'rankName' => $authService->rankName($user['rank_id'] !== null ? (int) $user['rank_id'] : null),
            'badges' => (new BadgeService($this->app->db))->listForUser($userId),
            'csrfToken' => $this->app->session->csrfToken(),
            'saved' => $request->query('saved') === '1',
            'deleteError' => $request->query('delete_error'),
            'avatarError' => $request->query('avatar_error') === '1',
            'apiTokens' => (new ApiTokenService($this->app->db))->listForUser($userId),
            'newToken' => $newToken,
            'quickAdd' => $quickAdd,
            'contributions' => (new ContributionAggregator($this->app->db, $modules))->forUser($userId),
        ]);

        return Response::html($this->app->renderPage($content, $request));
    }

    public function createToken(Request $request): Response
    {
        if (!$this->app->auth->check()) {
            return Response::redirect('/login');
        }

        if (!$this->app->session->verifyCsrf($request->input('_csrf'))) {
            return Response::html('Invalid request.', 400);
        }

        $name = trim((string) $request->input('name', ''));
        if ($name === '') {
            return Response::redirect('/profile');
        }

        $user = $this->app->auth->user();
        $result = (new ApiTokenService($this->app->db))->createToken((int) $user['id'], $name);
        $this->app->session->set('flash_new_api_token', $result['token']);

        return Response::redirect('/profile');
    }

    public function revokeToken(Request $request): Response
    {
        if (!$this->app->auth->check()) {
            return Response::redirect('/login');
        }

        if (!$this->app->session->verifyCsrf($request->input('_csrf'))) {
            return Response::html('Invalid request.', 400);
        }

        $user = $this->app->auth->user();
        (new ApiTokenService($this->app->db))->revoke((int) $request->param('id', '0'), (int) $user['id']);

        return Response::redirect('/profile');
    }

    /** A JSON download of the member's own account fields plus a manifest of content they've authored — see AccountExportService. */
    public function export(Request $request): Response
    {
        if (!$this->app->auth->check()) {
            return Response::redirect('/login');
        }

        $user = $this->app->auth->user();
        $data = (new AccountExportService($this->app->db, $this->app->modules))->export($user);
        $json = (string) json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return Response::file($json, 'application/json', $user['username'] . '-stratum-export.json');
    }

    /**
     * Self-service account deletion — requires re-entering your password
     * (the same confirmation weight a destructive action like this
     * deserves, distinct from every other action on this page which only
     * needs a valid session + CSRF token) and refuses if you're the
     * site's last admin. Soft-delete only, your content stays exactly
     * where it is — see AuthService::softDeleteAccount().
     */
    public function delete(Request $request): Response
    {
        if (!$this->app->auth->check()) {
            return Response::redirect('/login');
        }

        if (!$this->app->session->verifyCsrf($request->input('_csrf'))) {
            return Response::html('Invalid request.', 400);
        }

        $user = $this->app->auth->user();
        $authService = new AuthService($this->app->db);
        $password = (string) $request->input('password', '');

        if ($authService->findByCredentials($user['username'], $password) === null) {
            return Response::redirect('/profile?delete_error=' . rawurlencode('Incorrect password.'));
        }

        if ($authService->isLastAdmin((int) $user['id'])) {
            return Response::redirect('/profile?delete_error=' . rawurlencode('You are the only admin — promote another member to admin before deleting this account.'));
        }

        $authService->softDeleteAccount((int) $user['id']);
        $this->app->auth->logout();

        return Response::redirect('/');
    }

    public function update(Request $request): Response
    {
        if (!$this->app->auth->check()) {
            return Response::redirect('/login');
        }

        if (!$this->app->session->verifyCsrf($request->input('_csrf'))) {
            return Response::html('Invalid request.', 400);
        }

        $user = $this->app->auth->user();
        $authService = new AuthService($this->app->db);
        $authService->updateProfile(
            (int) $user['id'],
            (string) $request->input('about_me', ''),
            trim((string) $request->input('signature', '')),
            (string) $request->input('banner_url', '')
        );

        return Response::redirect('/profile?saved=1');
    }

    /**
     * Always re-encodes to a fixed `{userId}.jpg` via ImageThumbnailer
     * (same "one canonical file, re-upload replaces it" shape as the
     * header banner) — no need to track an extension per user the way
     * the banner tracks `header_banner_ext`, since the output format
     * never varies regardless of what was uploaded.
     */
    public function uploadAvatar(Request $request): Response
    {
        if (!$this->app->auth->check()) {
            return Response::redirect('/login');
        }

        if (!$this->app->session->verifyCsrf($request->input('_csrf'))) {
            return Response::html('Invalid request.', 400);
        }

        $fileEntry = $request->file('avatar');
        if ($fileEntry === null) {
            return Response::redirect('/profile');
        }

        $validator = new FileUploadValidator(self::MAX_AVATAR_SIZE, self::ALLOWED_AVATAR_MIME_EXTENSIONS);
        $validated = $validator->validate($fileEntry);
        if ($validated === null) {
            return Response::redirect('/profile?avatar_error=1');
        }

        $userId = (int) $this->app->auth->user()['id'];

        $dir = $this->avatarStorageDir();
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        (new ImageThumbnailer())->make($validated['tmpPath'], $validated['mimeType'], "{$dir}/{$userId}.jpg", 256);
        (new AuthService($this->app->db))->updateAvatarUrl($userId, '/avatar/' . $userId);

        return Response::redirect('/profile?saved=1');
    }

    public function removeAvatar(Request $request): Response
    {
        if (!$this->app->auth->check()) {
            return Response::redirect('/login');
        }

        if (!$this->app->session->verifyCsrf($request->input('_csrf'))) {
            return Response::html('Invalid request.', 400);
        }

        $userId = (int) $this->app->auth->user()['id'];

        $path = "{$this->avatarStorageDir()}/{$userId}.jpg";
        if (is_file($path)) {
            unlink($path);
        }

        (new AuthService($this->app->db))->updateAvatarUrl($userId, null);

        return Response::redirect('/profile?saved=1');
    }

    /**
     * Public, no auth guard — an avatar is shown on a member's public
     * profile page to anyone, same visibility as the page itself.
     */
    public function avatar(Request $request): Response
    {
        $userId = (int) $request->param('userId', '0');
        $path = "{$this->avatarStorageDir()}/{$userId}.jpg";

        if ($userId <= 0 || !is_file($path)) {
            return Response::notFound();
        }

        return Response::streamFile((string) file_get_contents($path), 'image/jpeg');
    }

    private function avatarStorageDir(): string
    {
        return $this->app->rootDir . '/storage/uploads/users/avatars';
    }
}
