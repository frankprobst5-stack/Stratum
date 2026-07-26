<?php

declare(strict_types=1);

namespace Tests\Core;

use Stratum\Core\ContributionAggregator;
use Stratum\Modules\Blog\BlogController;
use Stratum\Modules\Blog\BlogService;
use Stratum\Modules\Users\MemberProfileController;
use Tests\TestCase;

final class BlogModuleTest extends TestCase
{
    /** @var int[] */
    private array $postIds = [];

    protected function tearDown(): void
    {
        foreach ($this->postIds as $id) {
            $this->db->execute('DELETE FROM ' . $this->db->table('blog_posts') . ' WHERE id = :id', ['id' => $id]);
        }

        parent::tearDown();
    }

    private function backdate(int $id, string $datetime): void
    {
        $this->db->execute(
            'UPDATE ' . $this->db->table('blog_posts') . ' SET created_at = :dt WHERE id = :id',
            ['dt' => $datetime, 'id' => $id]
        );
    }

    public function testCreateAndFind(): void
    {
        $user = $this->createUser();
        $service = new BlogService($this->db);

        $postId = $service->create((int) $user['id'], 'Test blog post', 'Body [b]with bbcode[/b]');
        $this->postIds[] = $postId;

        $post = $service->find($postId);

        $this->assertSame('Test blog post', $post['title']);
        $this->assertSame((int) $user['id'], (int) $post['user_id']);
    }

    /** Same "collapse to latest per contributor" behavior every other Rule A module's query already has. */
    public function testListLatestPerContributorCollapsesToNewest(): void
    {
        $user = $this->createUser();
        $service = new BlogService($this->db);

        $olderId = $service->create((int) $user['id'], 'Older post', 'body');
        $this->postIds[] = $olderId;
        $this->backdate($olderId, '2020-01-01 00:00:00');

        $newerId = $service->create((int) $user['id'], 'Newer post', 'body');
        $this->postIds[] = $newerId;
        $this->backdate($newerId, '2020-06-01 00:00:00');

        $results = $service->listLatestPerContributor();
        $match = array_values(array_filter($results, static fn (array $r): bool => (int) $r['user_id'] === (int) $user['id']));

        $this->assertCount(1, $match);
        $this->assertSame('Newer post', $match[0]['title']);
    }

    /** Blogs, unlike Articles, has no moderation step — but still gated by the blogs.create capability. */
    public function testCreateRequiresCapability(): void
    {
        $user = $this->createUser();
        $app = $this->asUser($user);
        $csrf = $app->session->csrfToken();

        $controller = new BlogController($app);
        $title = 'Should not be created ' . bin2hex(random_bytes(4));
        $request = $this->makeRequest('POST', '/blogs/create', body: [
            '_csrf' => $csrf, 'title' => $title, 'body' => 'body',
        ]);

        $response = $controller->create($request);

        $this->assertSame(403, $response->status());

        $service = new BlogService($this->db);
        $rows = $service->listLatestPerContributor();
        $match = array_filter($rows, static fn (array $r): bool => $r['title'] === $title);
        $this->assertSame([], $match);
    }

    public function testCreatePublishesImmediately(): void
    {
        $user = $this->createUser();
        $this->grantCapability((int) $user['id'], 'blogs.create');
        $app = $this->asUser($user);
        $csrf = $app->session->csrfToken();

        $controller = new BlogController($app);
        $title = 'Immediate publish test ' . bin2hex(random_bytes(4));
        $request = $this->makeRequest('POST', '/blogs/create', body: [
            '_csrf' => $csrf, 'title' => $title, 'body' => 'body text',
        ]);

        $response = $controller->create($request);
        $this->assertSame(302, $response->status());

        $service = new BlogService($this->db);
        $rows = $service->listLatestPerContributor();
        $match = array_values(array_filter($rows, static fn (array $r): bool => $r['title'] === $title));
        $this->postIds[] = (int) $match[0]['id'];

        // Immediately visible on the public aggregator — no draft/review state, unlike Articles.
        $this->assertCount(1, $match);
    }

    public function testAggregatorPageLinksToContributorWall(): void
    {
        $user = $this->createUser();
        $service = new BlogService($this->db);
        $title = 'Aggregator page test post ' . bin2hex(random_bytes(4));
        $postId = $service->create((int) $user['id'], $title, 'body');
        $this->postIds[] = $postId;

        $controller = new BlogController($this->app);
        $response = $controller->index($this->makeRequest('GET', '/blogs'));
        $html = $response->body();

        $this->assertStringContainsString($title, $html);
        $this->assertStringContainsString('/members/' . $user['username'] . '?type=blog', $html);
    }

    public function testContributionAggregatorIncludesBlogSection(): void
    {
        $user = $this->createUser();
        $service = new BlogService($this->db);
        $postId = $service->create((int) $user['id'], 'Aggregator blog test', 'A body long enough to excerpt.');
        $this->postIds[] = $postId;

        $result = (new ContributionAggregator($this->db, $this->app->modules))->forUser((int) $user['id']);

        $this->assertArrayHasKey('blog', $result);
        $this->assertSame('/blogs/' . $postId, $result['blog'][0]['url']);
    }

    /** The Wall's "blog" tab used to always be empty (Part 1/2, before this module existed) — confirms it now shows real content. */
    public function testWallBlogTabShowsRealContent(): void
    {
        $user = $this->createUser();
        $service = new BlogService($this->db);
        $title = 'Wall tab blog test ' . bin2hex(random_bytes(4));
        $postId = $service->create((int) $user['id'], $title, 'body');
        $this->postIds[] = $postId;

        $controller = new MemberProfileController($this->app);
        $request = $this->makeRequest('GET', '/members/' . $user['username'], query: ['type' => 'blog']);
        $request->setRouteParams(['username' => $user['username']]);

        $response = $controller->show($request);

        $this->assertStringContainsString($title, $response->body());
    }
}
