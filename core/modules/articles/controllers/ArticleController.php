<?php

declare(strict_types=1);

namespace Stratum\Modules\Articles;

use Stratum\Core\App;
use Stratum\Core\BBCodeParser;
use Stratum\Core\Request;
use Stratum\Core\Response;
use Stratum\Core\SeoService;
use Stratum\Core\TimeAgo;
use Stratum\Modules\Bookmarks\BookmarkService;
use Stratum\Modules\Comments\CommentService;
use Stratum\Modules\Ratings\RatingService;
use Stratum\Modules\Tags\TagService;
use Stratum\Modules\Users\AuthService;

final class ArticleController
{
    public function __construct(private readonly App $app)
    {
    }

    /** Contribution Cards Part 3, "Rule A" — see VideoController::index()'s docblock (video module) for the full reasoning; same shape here. listLatestPerContributor() is already published-only, unlike listPublished() this replaces there's no separate visibility filter needed. */
    public function index(Request $request): Response
    {
        $service = new ArticleService($this->app->db);
        $rows = $service->listLatestPerContributor();

        $authors = new AuthService($this->app->db);
        $creators = $authors->findByIds(array_column($rows, 'author_id'));

        $cards = array_values(array_filter(array_map(
            static function (array $a) use ($creators): ?array {
                $creator = $creators[(int) $a['author_id']] ?? null;
                if ($creator === null) {
                    return null;
                }

                return [
                    'title' => $a['title'],
                    'url' => '/members/' . $creator['username'] . '?type=articles',
                    'date' => $a['created_at'],
                    'timeAgo' => TimeAgo::format($a['created_at']),
                    'thumbnailUrl' => $a['featured_image_url'] ?? null,
                    'statusLabel' => null,
                    'excerpt' => $a['excerpt'] ?? null,
                    'creator' => ['username' => $creator['username'], 'avatarUrl' => $creator['avatar_url'] ?? null],
                ];
            },
            $rows
        )));

        $content = $this->app->templates->render('articles', 'index', ['cards' => $cards]);

        return Response::html($this->app->renderPage($content, $request));
    }

    public function showCreate(Request $request): Response
    {
        if (($guard = $this->requireCapability('articles.create')) !== null) {
            return $guard;
        }

        $service = new ArticleService($this->app->db);

        $content = $this->app->templates->render('articles', 'create', [
            'categories' => $service->listCategories(),
            'csrfToken' => $this->app->session->csrfToken(),
        ]);

        return Response::html($this->app->renderPage($content, $request));
    }

    /**
     * Member-submitted articles always save as a draft, regardless of
     * anything the request claims — the moderation guard agreed for this
     * new public surface (every other member-facing create flow in this
     * app publishes immediately; this is the one case where the content
     * type itself, articles, is otherwise admin-only to create at all).
     * An admin reviews and publishes from the existing /admin/articles
     * panel exactly like any admin-authored draft.
     */
    public function create(Request $request): Response
    {
        if (($guard = $this->requireCapability('articles.create')) !== null) {
            return $guard;
        }

        if (!$this->app->session->verifyCsrf($request->input('_csrf'))) {
            return Response::html('Invalid request.', 400);
        }

        $service = new ArticleService($this->app->db, $this->imageStorageDir());
        $user = $this->app->auth->user();

        $featuredImageUrl = null;
        $fileEntry = $request->file('featured_image');
        if ($fileEntry !== null) {
            $validated = $service->validateFeaturedImageUpload($fileEntry);
            if ($validated !== null) {
                $featuredImageUrl = $service->storeFeaturedImage($validated);
            }
        }

        $service->create([
            'author_id' => $user['id'],
            'category_id' => (int) $request->input('category_id', '0') ?: null,
            'title' => (string) $request->input('title', ''),
            'excerpt' => (string) $request->input('excerpt', ''),
            'featured_image_url' => $featuredImageUrl ?? '',
            'body' => (string) $request->input('body', ''),
            'publish_action' => 'draft',
        ]);

        return Response::redirect('/profile?saved=1');
    }

    public function show(Request $request): Response
    {
        $slug = (string) $request->param('slug', '');
        $service = new ArticleService($this->app->db);
        $article = $service->findPublishedBySlug($slug);

        if ($article === null) {
            return Response::notFound();
        }

        $revision = $service->currentRevision((int) $article['id']);
        $authors = new AuthService($this->app->db);
        $comments = new CommentService($this->app->db);
        $bbcode = new BBCodeParser();

        $commentRows = $comments->listFor('article', (int) $article['id']);
        $commentRows = array_map(
            fn (array $comment): array => $comment + ['authorName' => $this->authorName($authors, $comment)],
            $commentRows
        );

        // isEnabled gate, not a `requires` edge — with bookmarks off, the
        // button just doesn't render (same pattern forum's Report link uses).
        $showBookmark = $this->app->modules->isEnabled('bookmarks') && $this->app->auth->check();
        $isBookmarked = $showBookmark
            && (new BookmarkService($this->app->db))->isBookmarked('article', (int) $article['id'], (int) $this->app->auth->user()['id']);

        $showRatings = $this->app->modules->isEnabled('ratings');
        $ratingSummary = null;
        $myRating = null;
        if ($showRatings) {
            $ratings = new RatingService($this->app->db);
            $ratingSummary = $ratings->summaryFor('article', (int) $article['id']);
            $currentUser = $this->app->auth->user();
            $myRating = $currentUser !== null ? $ratings->myRating('article', (int) $article['id'], (int) $currentUser['id']) : null;
        }

        $tags = $this->app->modules->isEnabled('tags')
            ? (new TagService($this->app->db))->tagsFor('article', (int) $article['id'])
            : [];

        $content = $this->app->templates->render('articles', 'show', [
            'article' => $article + [
                'authorName' => $this->authorName($authors, $article),
                'renderedBody' => $revision !== null ? $bbcode->render($revision['body']) : '',
            ],
            'tags' => $tags,
            'comments' => $commentRows,
            'canComment' => $this->app->auth->can('comments.create'),
            'canManage' => $this->app->auth->can('articles.manage'),
            'isLoggedIn' => $this->app->auth->check(),
            'showBookmark' => $showBookmark,
            'isBookmarked' => $isBookmarked,
            'showRatings' => $showRatings,
            'canRate' => $showRatings && $this->app->auth->can('ratings.create'),
            'ratingSummary' => $ratingSummary,
            'myRating' => $myRating,
            'csrfToken' => $this->app->session->csrfToken(),
        ]);

        $seo = [
            'title' => $article['title'],
            'description' => $article['excerpt'] ?? (new SeoService())->excerpt((string) ($revision['body'] ?? '')),
            'ogType' => 'article',
        ];

        return Response::html($this->app->renderPage($content, $request, $seo));
    }

    public function history(Request $request): Response
    {
        $service = new ArticleService($this->app->db);
        $article = $service->findPublishedBySlug((string) $request->param('slug', ''));
        if ($article === null) {
            return Response::notFound();
        }

        $authors = new AuthService($this->app->db);
        $revisions = array_map(
            fn (array $r): array => $r + ['authorName' => $this->authorName($authors, $r)],
            $service->listRevisions((int) $article['id'])
        );

        $content = $this->app->templates->render('articles', 'history', [
            'article' => $article,
            'revisions' => $revisions,
        ]);

        return Response::html($this->app->renderPage($content, $request));
    }

    public function showRevision(Request $request): Response
    {
        $service = new ArticleService($this->app->db);
        $article = $service->findPublishedBySlug((string) $request->param('slug', ''));
        if ($article === null) {
            return Response::notFound();
        }

        $revision = $service->findRevision((int) $request->param('revisionId', '0'));
        if ($revision === null || (int) $revision['article_id'] !== (int) $article['id']) {
            return Response::notFound();
        }

        $authors = new AuthService($this->app->db);
        $bbcode = new BBCodeParser();

        $content = $this->app->templates->render('articles', 'revision', [
            'article' => $article,
            'revision' => $revision,
            'renderedBody' => $bbcode->render($revision['body']),
            'authorName' => $this->authorName($authors, $revision),
            'canManage' => $this->app->auth->can('articles.manage'),
            'csrfToken' => $this->app->session->csrfToken(),
        ]);

        return Response::html($this->app->renderPage($content, $request));
    }

    public function restoreRevision(Request $request): Response
    {
        if (!$this->app->auth->check()) {
            return Response::redirect('/login');
        }

        if (!$this->app->auth->can('articles.manage')) {
            return Response::forbidden();
        }

        if (!$this->app->session->verifyCsrf($request->input('_csrf'))) {
            return Response::html('Invalid request.', 400);
        }

        $service = new ArticleService($this->app->db);
        $article = $service->findPublishedBySlug((string) $request->param('slug', ''));
        if ($article === null) {
            return Response::notFound();
        }

        $user = $this->app->auth->user();
        $service->restoreRevision((int) $article['id'], (int) $user['id'], (int) $request->param('revisionId', '0'));

        return Response::redirect('/articles/' . $article['slug'] . '/history');
    }

    /**
     * Public, no auth guard — a featured image is shown on the public
     * article page/front-page blocks to anyone. Filename is validated
     * against the exact shape `ArticleService::storeFeaturedImage()`
     * generates (32 hex chars + `.jpg`) before touching the filesystem —
     * never trust a route param directly as a path component.
     */
    public function image(Request $request): Response
    {
        $filename = (string) $request->param('filename', '');
        if (preg_match('/^[a-f0-9]{32}\.jpg$/', $filename) !== 1) {
            return Response::notFound();
        }

        $path = (new ArticleService($this->app->db, $this->app->rootDir . '/storage/uploads/articles'))->absoluteImagePath($filename);
        if (!is_file($path)) {
            return Response::notFound();
        }

        return Response::streamFile((string) file_get_contents($path), 'image/jpeg');
    }

    /** @param array<string, mixed> $row a row with a 'user_id' or 'author_id' column */
    private function authorName(AuthService $authors, array $row): string
    {
        $userId = (int) ($row['author_id'] ?? $row['user_id'] ?? 0);
        $user = $authors->findById($userId);

        return $user['username'] ?? 'Unknown';
    }

    private function imageStorageDir(): string
    {
        return $this->app->rootDir . '/storage/uploads/articles';
    }

    private function requireCapability(string $capability): ?Response
    {
        if (!$this->app->auth->check()) {
            return Response::redirect('/login');
        }

        if (!$this->app->auth->can($capability)) {
            return Response::forbidden();
        }

        return null;
    }
}
