<?php

declare(strict_types=1);

namespace Tests\Core;

use Stratum\Core\ContributionAggregator;
use Stratum\Modules\Articles\ArticleService;
use Stratum\Modules\Classifieds\ClassifiedsService;
use Stratum\Modules\Downloads\DownloadService;
use Stratum\Modules\Gallery\GalleryService;
use Stratum\Modules\Links\LinkService;
use Stratum\Modules\Video\VideoService;
use Tests\TestCase;

final class ContributionAggregatorTest extends TestCase
{
    /** @var array<string, int[]> table => ids, cleaned up in tearDown() */
    private array $created = [
        'videos' => [], 'video_categories' => [],
        'classifieds_listings' => [], 'classifieds_categories' => [],
        'downloads_files' => [], 'downloads_versions' => [], 'downloads_categories' => [],
        'articles' => [], 'articles_revisions' => [],
        'links' => [], 'link_categories' => [],
        'gallery_albums' => [], 'gallery_photos' => [],
    ];

    protected function tearDown(): void
    {
        $this->db->execute('DELETE FROM ' . $this->db->table('downloads_versions') . ' WHERE file_id IN (' . (implode(',', $this->created['downloads_files']) ?: '0') . ')');
        $this->db->execute('DELETE FROM ' . $this->db->table('gallery_photos') . ' WHERE album_id IN (' . (implode(',', $this->created['gallery_albums']) ?: '0') . ')');
        $this->db->execute('DELETE FROM ' . $this->db->table('articles_revisions') . ' WHERE article_id IN (' . (implode(',', $this->created['articles']) ?: '0') . ')');

        foreach (['videos', 'video_categories', 'classifieds_listings', 'classifieds_categories',
                  'downloads_files', 'downloads_categories', 'articles', 'links', 'link_categories', 'gallery_albums'] as $table) {
            foreach ($this->created[$table] as $id) {
                $this->db->execute('DELETE FROM ' . $this->db->table($table) . ' WHERE id = :id', ['id' => $id]);
            }
        }

        parent::tearDown();
    }

    private function videoCategoryId(): int
    {
        $service = new VideoService($this->db, '/tmp');
        $name = 'agg test video cat ' . bin2hex(random_bytes(4));
        $service->createCategory($name);
        $id = (int) array_values(array_filter($service->listCategories(), static fn (array $c): bool => $c['name'] === $name))[0]['id'];
        $this->created['video_categories'][] = $id;

        return $id;
    }

    private function classifiedsCategoryId(): int
    {
        $service = new ClassifiedsService($this->db, '/tmp');
        $name = 'agg test classifieds cat ' . bin2hex(random_bytes(4));
        $service->createCategory($name);
        $id = (int) array_values(array_filter($service->listCategories(), static fn (array $c): bool => $c['name'] === $name))[0]['id'];
        $this->created['classifieds_categories'][] = $id;

        return $id;
    }

    private function downloadsCategoryId(): int
    {
        $service = new DownloadService($this->db, '/tmp');
        $name = 'agg test downloads cat ' . bin2hex(random_bytes(4));
        $service->createCategory($name);
        $id = (int) array_values(array_filter($service->listCategories(), static fn (array $c): bool => $c['name'] === $name))[0]['id'];
        $this->created['downloads_categories'][] = $id;

        return $id;
    }

    private function linkCategoryId(): int
    {
        $service = new LinkService($this->db);
        $name = 'agg test link cat ' . bin2hex(random_bytes(4));
        $service->createCategory($name);
        $id = (int) array_values(array_filter($service->listCategories(), static fn (array $c): bool => $c['name'] === $name))[0]['id'];
        $this->created['link_categories'][] = $id;

        return $id;
    }

    public function testVideoContributionIncludesYoutubeThumbnail(): void
    {
        $user = $this->createUser();
        $categoryId = $this->videoCategoryId();
        $service = new VideoService($this->db, '/tmp');
        $videoId = $service->createFromUrl($categoryId, (int) $user['id'], 'Agg test video', '', 'youtube', 'dQw4w9WgXcQ');
        $this->created['videos'][] = $videoId;

        $result = (new ContributionAggregator($this->db, $this->app->modules))->forUser((int) $user['id']);

        $this->assertArrayHasKey('video', $result);
        $this->assertSame('/videos/' . $videoId, $result['video'][0]['url']);
        $this->assertSame('https://img.youtube.com/vi/dQw4w9WgXcQ/mqdefault.jpg', $result['video'][0]['thumbnailUrl']);
        $this->assertSame($user['username'], $result['video'][0]['creator']['username']);
        $this->assertSame('just now', $result['video'][0]['timeAgo']);
    }

    public function testClassifiedsContributionShowsSoldStatus(): void
    {
        $user = $this->createUser();
        $categoryId = $this->classifiedsCategoryId();
        $service = new ClassifiedsService($this->db, '/tmp');
        $listingId = $service->createListing($categoryId, (int) $user['id'], 'Agg test listing', '', '10', null);
        $this->created['classifieds_listings'][] = $listingId;
        $service->setStatus($listingId, 'sold');

        $result = (new ContributionAggregator($this->db, $this->app->modules))->forUser((int) $user['id']);

        $this->assertArrayHasKey('classifieds', $result);
        $this->assertSame('Sold', $result['classifieds'][0]['statusLabel']);
        $this->assertSame('$10.00', $result['classifieds'][0]['priceLabel']);
    }

    public function testClassifiedsContributionShowsContactForPriceWhenPriceIsNull(): void
    {
        $user = $this->createUser();
        $categoryId = $this->classifiedsCategoryId();
        $service = new ClassifiedsService($this->db, '/tmp');
        $listingId = $service->createListing($categoryId, (int) $user['id'], 'Agg test free listing', '', null, null);
        $this->created['classifieds_listings'][] = $listingId;

        $result = (new ContributionAggregator($this->db, $this->app->modules))->forUser((int) $user['id']);

        $this->assertSame('Contact for price', $result['classifieds'][0]['priceLabel']);
    }

    /** Confirms the downloads_versions v1-uploader join actually works — a plain WHERE on downloads_files alone couldn't, since it has no owner column. */
    public function testDownloadsContributionViaVersionJoin(): void
    {
        $user = $this->createUser();
        $categoryId = $this->downloadsCategoryId();
        $now = date('Y-m-d H:i:s');

        $fileId = (int) $this->db->insert('downloads_files', [
            'category_id' => $categoryId, 'title' => 'Agg test file', 'description' => null,
            'download_count' => 0, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->created['downloads_files'][] = $fileId;

        $this->db->insert('downloads_versions', [
            'file_id' => $fileId, 'uploader_id' => (int) $user['id'], 'filename' => '2026/07/test.txt',
            'original_name' => 'test.txt', 'mime_type' => 'text/plain', 'size' => 123,
            'version_number' => 1, 'created_at' => $now,
        ]);

        $result = (new ContributionAggregator($this->db, $this->app->modules))->forUser((int) $user['id']);

        $this->assertArrayHasKey('downloads', $result);
        $this->assertSame('/downloads/files/' . $fileId, $result['downloads'][0]['url']);
    }

    public function testArticlesDraftVisibleOnlyWhenNotPublishedOnly(): void
    {
        $user = $this->createUser();
        $service = new ArticleService($this->db);
        $result = $service->create([
            'author_id' => $user['id'], 'category_id' => null, 'title' => 'Agg test draft',
            'excerpt' => '', 'featured_image_url' => '', 'body' => 'body', 'publish_action' => 'draft',
        ]);
        $this->created['articles'][] = $result['articleId'];

        $aggregator = new ContributionAggregator($this->db, $this->app->modules);

        $private = $aggregator->forUser((int) $user['id'], publishedOnly: false);
        $this->assertArrayHasKey('articles', $private);
        $this->assertSame('Pending review', $private['articles'][0]['statusLabel']);
        $this->assertNull($private['articles'][0]['url']);

        $public = $aggregator->forUser((int) $user['id'], publishedOnly: true);
        $this->assertArrayNotHasKey('articles', $public);
    }

    public function testPublishedArticleVisibleOnPublicWall(): void
    {
        $user = $this->createUser();
        $service = new ArticleService($this->db);
        $result = $service->create([
            'author_id' => $user['id'], 'category_id' => null, 'title' => 'Agg test published',
            'excerpt' => 'A short summary for the card.', 'featured_image_url' => '', 'body' => 'body', 'publish_action' => 'now',
        ]);
        $this->created['articles'][] = $result['articleId'];

        $public = (new ContributionAggregator($this->db, $this->app->modules))->forUser((int) $user['id'], publishedOnly: true);

        $this->assertArrayHasKey('articles', $public);
        $this->assertNull($public['articles'][0]['statusLabel']);
        $this->assertNotNull($public['articles'][0]['url']);
        $this->assertSame('A short summary for the card.', $public['articles'][0]['excerpt']);
    }

    public function testLinksContribution(): void
    {
        $user = $this->createUser();
        $categoryId = $this->linkCategoryId();
        $service = new LinkService($this->db);
        $linkId = $service->createLink($categoryId, (int) $user['id'], 'Agg test link', 'https://example.test', '');
        $this->created['links'][] = $linkId;

        $result = (new ContributionAggregator($this->db, $this->app->modules))->forUser((int) $user['id']);

        $this->assertArrayHasKey('links', $result);
        $this->assertSame('/links/' . $linkId . '/visit', $result['links'][0]['url']);
    }

    /** Confirms the gallery_photos earliest-photo join correctly attributes the album to its original creator. */
    public function testGalleryContributionViaCoverPhotoJoin(): void
    {
        $user = $this->createUser();
        $now = date('Y-m-d H:i:s');

        $albumId = (int) $this->db->insert('gallery_albums', [
            'title' => 'Agg test album', 'description' => null, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->created['gallery_albums'][] = $albumId;

        $this->db->insert('gallery_photos', [
            'album_id' => $albumId, 'uploader_id' => (int) $user['id'], 'caption' => null,
            'filename' => '2026/07/test.jpg', 'thumbnail_filename' => '2026/07/test_thumb.jpg',
            'mime_type' => 'image/jpeg', 'size' => 123, 'width' => 100, 'height' => 100,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        $result = (new ContributionAggregator($this->db, $this->app->modules))->forUser((int) $user['id']);

        $this->assertArrayHasKey('gallery', $result);
        $this->assertSame('/gallery/albums/' . $albumId, $result['gallery'][0]['url']);
        $this->assertStringContainsString('/gallery/photos/', $result['gallery'][0]['thumbnailUrl']);
    }

    public function testUserWithNoContributionsGetsEmptyResult(): void
    {
        $user = $this->createUser();

        $result = (new ContributionAggregator($this->db, $this->app->modules))->forUser((int) $user['id']);

        $this->assertSame([], $result);
    }
}
