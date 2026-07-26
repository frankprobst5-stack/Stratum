<?php

declare(strict_types=1);

namespace Tests\Core;

use Stratum\Modules\Articles\ArticleController;
use Stratum\Modules\Articles\ArticleService;
use Tests\TestCase;

final class ArticleControllerCreateTest extends TestCase
{
    /** @var int[] article ids created by this test, cleaned up (cascades to revisions) in tearDown() */
    private array $articleIds = [];

    protected function tearDown(): void
    {
        foreach ($this->articleIds as $id) {
            $this->db->execute('DELETE FROM ' . $this->db->table('articles_revisions') . ' WHERE article_id = :id', ['id' => $id]);
            $this->db->execute('DELETE FROM ' . $this->db->table('articles') . ' WHERE id = :id', ['id' => $id]);
        }
        $this->articleIds = [];

        parent::tearDown();
    }

    public function testCreateAlwaysSavesAsDraftRegardlessOfSubmittedAction(): void
    {
        $user = $this->createUser();
        $this->grantCapability((int) $user['id'], 'articles.create');
        $app = $this->asUser($user);
        $csrf = $app->session->csrfToken();

        $controller = new ArticleController($app);
        $title = 'Quick-add test article ' . bin2hex(random_bytes(4));

        // publish_action isn't even a field on the public form, but a
        // maliciously crafted request trying to force it to 'now' must
        // still be ignored — the controller hardcodes 'draft', never
        // trusts request input for this.
        $request = $this->makeRequest('POST', '/articles/create', body: [
            '_csrf' => $csrf,
            'title' => $title,
            'category_id' => '',
            'excerpt' => '',
            'body' => 'Body text',
            'publish_action' => 'now',
        ]);

        $response = $controller->create($request);
        $this->assertSame(302, $response->status());

        $service = new ArticleService($this->db);
        $articles = array_values(array_filter($service->listAll(), static fn (array $a): bool => $a['title'] === $title));
        $this->assertCount(1, $articles);
        $this->articleIds[] = (int) $articles[0]['id'];

        $this->assertSame(0, (int) $articles[0]['is_published']);
        $this->assertNull($articles[0]['published_at']);
    }

    public function testCreateRequiresTheCapability(): void
    {
        $user = $this->createUser();
        $app = $this->asUser($user);
        $csrf = $app->session->csrfToken();

        $controller = new ArticleController($app);
        $request = $this->makeRequest('POST', '/articles/create', body: [
            '_csrf' => $csrf,
            'title' => 'Should never be created',
            'body' => 'Body text',
        ]);

        $response = $controller->create($request);

        $this->assertSame(403, $response->status());

        $service = new ArticleService($this->db);
        $matches = array_filter($service->listAll(), static fn (array $a): bool => $a['title'] === 'Should never be created');
        $this->assertSame([], $matches);
    }

    public function testShowCreateRedirectsGuestsToLogin(): void
    {
        $controller = new ArticleController($this->app);
        $response = $controller->showCreate($this->makeRequest('GET', '/articles/create'));

        $this->assertSame(302, $response->status());
    }
}
