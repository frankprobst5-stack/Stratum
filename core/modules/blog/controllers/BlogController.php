<?php

declare(strict_types=1);

namespace Stratum\Modules\Blog;

use Stratum\Core\App;
use Stratum\Core\BBCodeParser;
use Stratum\Core\Request;
use Stratum\Core\Response;
use Stratum\Core\SeoService;
use Stratum\Core\TimeAgo;
use Stratum\Modules\Users\AuthService;

final class BlogController
{
    public function __construct(private readonly App $app)
    {
    }

    /** Contribution Cards Part 3, "Rule A" — see VideoController::index()'s docblock (video module) for the full reasoning; same shape here, reusing the article-card partial since a blog post is the same "title + excerpt + date" shape an article is. */
    public function index(Request $request): Response
    {
        $service = new BlogService($this->app->db);
        $rows = $service->listLatestPerContributor();

        $authors = new AuthService($this->app->db);
        $creators = $authors->findByIds(array_column($rows, 'user_id'));
        $seo = new SeoService();

        $cards = array_values(array_filter(array_map(
            static function (array $b) use ($creators, $seo): ?array {
                $creator = $creators[(int) $b['user_id']] ?? null;
                if ($creator === null) {
                    return null;
                }

                return [
                    'title' => $b['title'],
                    'url' => '/members/' . $creator['username'] . '?type=blog',
                    'date' => $b['created_at'],
                    'timeAgo' => TimeAgo::format($b['created_at']),
                    'thumbnailUrl' => null,
                    'statusLabel' => null,
                    'excerpt' => $seo->excerpt($b['body']),
                    'creator' => ['username' => $creator['username'], 'avatarUrl' => $creator['avatar_url'] ?? null],
                ];
            },
            $rows
        )));

        $content = $this->app->templates->render('blog', 'index', [
            'cards' => $cards,
            'canPost' => $this->app->auth->can('blogs.create'),
        ]);

        return Response::html($this->app->renderPage($content, $request));
    }

    public function show(Request $request): Response
    {
        $service = new BlogService($this->app->db);
        $post = $service->find((int) $request->param('id', '0'));
        if ($post === null) {
            return Response::notFound();
        }

        $authors = new AuthService($this->app->db);
        $author = $authors->findById((int) $post['user_id']);
        $bbcode = new BBCodeParser();

        $content = $this->app->templates->render('blog', 'show', [
            'post' => $post,
            'authorName' => $author['username'] ?? 'Unknown',
            'renderedBody' => $bbcode->render($post['body']),
        ]);

        $seo = [
            'title' => $post['title'],
            'description' => (new SeoService())->excerpt($post['body']),
            'ogType' => 'article',
        ];

        return Response::html($this->app->renderPage($content, $request, $seo));
    }

    public function showCreate(Request $request): Response
    {
        if (($guard = $this->requireCapability('blogs.create')) !== null) {
            return $guard;
        }

        $content = $this->app->templates->render('blog', 'create', [
            'csrfToken' => $this->app->session->csrfToken(),
        ]);

        return Response::html($this->app->renderPage($content, $request));
    }

    public function create(Request $request): Response
    {
        if (($guard = $this->requireCapability('blogs.create')) !== null) {
            return $guard;
        }

        if (!$this->app->session->verifyCsrf($request->input('_csrf'))) {
            return Response::html('Invalid request.', 400);
        }

        $title = trim((string) $request->input('title', ''));
        $body = (string) $request->input('body', '');
        if ($title === '' || $body === '') {
            return Response::redirect('/blogs/create');
        }

        $service = new BlogService($this->app->db);
        $user = $this->app->auth->user();
        $postId = $service->create((int) $user['id'], $title, $body);

        return Response::redirect('/blogs/' . $postId);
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
