<?php

declare(strict_types=1);

namespace Tests\Core;

use Stratum\Modules\Video\VideoController;
use Stratum\Modules\Video\VideoService;
use Tests\TestCase;

final class VideoAggregatorPageTest extends TestCase
{
    /** @var int[] */
    private array $videoIds = [];
    /** @var int[] */
    private array $categoryIds = [];

    protected function tearDown(): void
    {
        foreach ($this->videoIds as $id) {
            $this->db->execute('DELETE FROM ' . $this->db->table('videos') . ' WHERE id = :id', ['id' => $id]);
        }
        foreach ($this->categoryIds as $id) {
            $this->db->execute('DELETE FROM ' . $this->db->table('video_categories') . ' WHERE id = :id', ['id' => $id]);
        }

        parent::tearDown();
    }

    /**
     * The card must link to the contributor's Wall
     * (/members/{username}?type=video), never the video's own show
     * page — the whole point of Contribution Cards Part 3's "Rule A".
     */
    public function testIndexCardLinksToContributorWallNotVideoPage(): void
    {
        $user = $this->createUser();
        $service = new VideoService($this->db, '/tmp');
        $name = 'video aggregator page test cat ' . bin2hex(random_bytes(4));
        $service->createCategory($name);
        $categoryId = (int) array_values(array_filter($service->listCategories(), static fn (array $c): bool => $c['name'] === $name))[0]['id'];
        $this->categoryIds[] = $categoryId;

        $title = 'Aggregator page test video ' . bin2hex(random_bytes(4));
        $videoId = $service->createFromUrl($categoryId, (int) $user['id'], $title, '', 'youtube', 'dQw4w9WgXcQ');
        $this->videoIds[] = $videoId;

        $controller = new VideoController($this->app);
        $response = $controller->index($this->makeRequest('GET', '/videos'));
        $html = $response->body();

        $this->assertStringContainsString($title, $html);
        $this->assertStringContainsString('/members/' . $user['username'] . '?type=video', $html);
        $this->assertStringNotContainsString('href="/videos/' . $videoId . '"', $html);
    }
}
