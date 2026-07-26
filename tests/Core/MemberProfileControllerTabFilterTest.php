<?php

declare(strict_types=1);

namespace Tests\Core;

use Stratum\Modules\Classifieds\ClassifiedsService;
use Stratum\Modules\Users\MemberProfileController;
use Stratum\Modules\Video\VideoService;
use Tests\TestCase;

final class MemberProfileControllerTabFilterTest extends TestCase
{
    /** @var array<string, int[]> */
    private array $created = ['videos' => [], 'video_categories' => [], 'classifieds_listings' => [], 'classifieds_categories' => []];

    protected function tearDown(): void
    {
        foreach (['videos', 'video_categories', 'classifieds_listings', 'classifieds_categories'] as $table) {
            foreach ($this->created[$table] as $id) {
                $this->db->execute('DELETE FROM ' . $this->db->table($table) . ' WHERE id = :id', ['id' => $id]);
            }
        }

        parent::tearDown();
    }

    private function videoCategoryId(VideoService $service): int
    {
        $name = 'tab filter test video cat ' . bin2hex(random_bytes(4));
        $service->createCategory($name);
        $id = (int) array_values(array_filter($service->listCategories(), static fn (array $c): bool => $c['name'] === $name))[0]['id'];
        $this->created['video_categories'][] = $id;

        return $id;
    }

    private function classifiedsCategoryId(ClassifiedsService $service): int
    {
        $name = 'tab filter test classifieds cat ' . bin2hex(random_bytes(4));
        $service->createCategory($name);
        $id = (int) array_values(array_filter($service->listCategories(), static fn (array $c): bool => $c['name'] === $name))[0]['id'];
        $this->created['classifieds_categories'][] = $id;

        return $id;
    }

    public function testTypeFilterShowsOnlyTheRequestedSection(): void
    {
        $user = $this->createUser();

        $videoService = new VideoService($this->db, '/tmp');
        $videoCategoryId = $this->videoCategoryId($videoService);
        $videoTitle = 'Tab filter test video ' . bin2hex(random_bytes(4));
        $this->created['videos'][] = $videoService->createFromUrl($videoCategoryId, (int) $user['id'], $videoTitle, '', 'youtube', 'abc123');

        $classifiedsService = new ClassifiedsService($this->db, '/tmp');
        $classifiedsCategoryId = $this->classifiedsCategoryId($classifiedsService);
        $classifiedTitle = 'Tab filter test listing ' . bin2hex(random_bytes(4));
        $this->created['classifieds_listings'][] = $classifiedsService->createListing($classifiedsCategoryId, (int) $user['id'], $classifiedTitle, '', '5', null);

        $controller = new MemberProfileController($this->app);

        $allRequest = $this->makeRequest('GET', '/members/' . $user['username']);
        $allRequest->setRouteParams(['username' => $user['username']]);
        $allResponse = $controller->show($allRequest);
        $this->assertStringContainsString($videoTitle, $allResponse->body());
        $this->assertStringContainsString($classifiedTitle, $allResponse->body());

        $request = $this->makeRequest('GET', '/members/' . $user['username'], query: ['type' => 'video']);
        $request->setRouteParams(['username' => $user['username']]);
        $videoOnlyResponse = $controller->show($request);

        $this->assertStringContainsString($videoTitle, $videoOnlyResponse->body());
        $this->assertStringNotContainsString($classifiedTitle, $videoOnlyResponse->body());
    }

    public function testInvalidTypeFallsBackToAll(): void
    {
        $user = $this->createUser();
        $videoService = new VideoService($this->db, '/tmp');
        $categoryId = $this->videoCategoryId($videoService);
        $videoTitle = 'Tab filter fallback video ' . bin2hex(random_bytes(4));
        $this->created['videos'][] = $videoService->createFromUrl($categoryId, (int) $user['id'], $videoTitle, '', 'youtube', 'xyz789');

        $controller = new MemberProfileController($this->app);
        $request = $this->makeRequest('GET', '/members/' . $user['username'], query: ['type' => 'not-a-real-type']);
        $request->setRouteParams(['username' => $user['username']]);

        $response = $controller->show($request);

        $this->assertStringContainsString($videoTitle, $response->body());
    }
}
