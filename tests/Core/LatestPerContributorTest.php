<?php

declare(strict_types=1);

namespace Tests\Core;

use Stratum\Modules\Articles\ArticleService;
use Stratum\Modules\Classifieds\ClassifiedsService;
use Stratum\Modules\Downloads\DownloadService;
use Stratum\Modules\Gallery\GalleryService;
use Stratum\Modules\Links\LinkService;
use Stratum\Modules\Video\VideoService;
use Tests\TestCase;

/**
 * Contribution Cards Part 3 — one test per module confirming
 * listLatestPerContributor() actually collapses multiple contributions
 * from the same user down to their single most recent one, while still
 * returning a separate card for each distinct contributor.
 */
final class LatestPerContributorTest extends TestCase
{
    /** @var array<string, int[]> table => ids, cleaned up in tearDown() */
    private array $created = [
        'videos' => [], 'video_categories' => [],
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

        foreach (['videos', 'video_categories', 'downloads_files', 'downloads_categories',
                  'articles', 'links', 'link_categories', 'gallery_albums'] as $table) {
            foreach ($this->created[$table] as $id) {
                $this->db->execute('DELETE FROM ' . $this->db->table($table) . ' WHERE id = :id', ['id' => $id]);
            }
        }

        parent::tearDown();
    }

    private function backdate(string $table, int $id, string $datetime): void
    {
        $this->db->execute(
            'UPDATE ' . $this->db->table($table) . ' SET created_at = :dt WHERE id = :id',
            ['dt' => $datetime, 'id' => $id]
        );
    }

    public function testVideoCollapsesToLatestPerContributor(): void
    {
        $userA = $this->createUser();
        $userB = $this->createUser();

        $service = new VideoService($this->db, '/tmp');
        $service->createCategory('agg query test video cat ' . bin2hex(random_bytes(4)));
        $categoryId = (int) array_values(array_filter($service->listCategories(), static fn (array $c): bool => str_starts_with($c['name'], 'agg query test video cat')))[0]['id'];
        $this->created['video_categories'][] = $categoryId;

        $olderId = $service->createFromUrl($categoryId, (int) $userA['id'], 'Older video A', '', 'youtube', 'aaa111');
        $this->created['videos'][] = $olderId;
        $this->backdate('videos', $olderId, '2020-01-01 00:00:00');

        $newerId = $service->createFromUrl($categoryId, (int) $userA['id'], 'Newer video A', '', 'youtube', 'bbb222');
        $this->created['videos'][] = $newerId;
        $this->backdate('videos', $newerId, '2020-06-01 00:00:00');

        $otherUserId = $service->createFromUrl($categoryId, (int) $userB['id'], 'Video B', '', 'youtube', 'ccc333');
        $this->created['videos'][] = $otherUserId;

        $results = $service->listLatestPerContributor();
        $titlesByUploader = [];
        foreach ($results as $row) {
            if ((int) $row['uploader_id'] === (int) $userA['id'] || (int) $row['uploader_id'] === (int) $userB['id']) {
                $titlesByUploader[(int) $row['uploader_id']] = $row['title'];
            }
        }

        $this->assertSame('Newer video A', $titlesByUploader[(int) $userA['id']]);
        $this->assertSame('Video B', $titlesByUploader[(int) $userB['id']]);
    }

    public function testDownloadsCollapsesToLatestPerContributor(): void
    {
        $user = $this->createUser();
        $service = new DownloadService($this->db, '/tmp');
        $service->createCategory('agg query test downloads cat ' . bin2hex(random_bytes(4)));
        $categoryId = (int) array_values(array_filter($service->listCategories(), static fn (array $c): bool => str_starts_with($c['name'], 'agg query test downloads cat')))[0]['id'];
        $this->created['downloads_categories'][] = $categoryId;

        $now = date('Y-m-d H:i:s');
        $olderFileId = (int) $this->db->insert('downloads_files', [
            'category_id' => $categoryId, 'title' => 'Older file', 'description' => null,
            'download_count' => 0, 'created_at' => '2020-01-01 00:00:00', 'updated_at' => $now,
        ]);
        $this->created['downloads_files'][] = $olderFileId;
        $this->db->insert('downloads_versions', [
            'file_id' => $olderFileId, 'uploader_id' => (int) $user['id'], 'filename' => '2020/01/a.txt',
            'original_name' => 'a.txt', 'mime_type' => 'text/plain', 'size' => 1, 'version_number' => 1, 'created_at' => $now,
        ]);

        $newerFileId = (int) $this->db->insert('downloads_files', [
            'category_id' => $categoryId, 'title' => 'Newer file', 'description' => null,
            'download_count' => 0, 'created_at' => '2020-06-01 00:00:00', 'updated_at' => $now,
        ]);
        $this->created['downloads_files'][] = $newerFileId;
        $this->db->insert('downloads_versions', [
            'file_id' => $newerFileId, 'uploader_id' => (int) $user['id'], 'filename' => '2020/06/b.txt',
            'original_name' => 'b.txt', 'mime_type' => 'text/plain', 'size' => 1, 'version_number' => 1, 'created_at' => $now,
        ]);

        $results = $service->listLatestPerContributor();
        $match = array_values(array_filter($results, static fn (array $r): bool => (int) $r['owner_id'] === (int) $user['id']));

        $this->assertCount(1, $match);
        $this->assertSame('Newer file', $match[0]['title']);
    }

    public function testGalleryCollapsesToLatestPerContributor(): void
    {
        $user = $this->createUser();
        $service = new GalleryService($this->db, '/tmp');
        $now = date('Y-m-d H:i:s');

        $olderAlbumId = (int) $this->db->insert('gallery_albums', [
            'title' => 'Older album', 'description' => null, 'created_at' => '2020-01-01 00:00:00', 'updated_at' => $now,
        ]);
        $this->created['gallery_albums'][] = $olderAlbumId;
        $this->db->insert('gallery_photos', [
            'album_id' => $olderAlbumId, 'uploader_id' => (int) $user['id'], 'caption' => null,
            'filename' => 'a.jpg', 'thumbnail_filename' => 'a_thumb.jpg', 'mime_type' => 'image/jpeg',
            'size' => 1, 'width' => 1, 'height' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);

        $newerAlbumId = (int) $this->db->insert('gallery_albums', [
            'title' => 'Newer album', 'description' => null, 'created_at' => '2020-06-01 00:00:00', 'updated_at' => $now,
        ]);
        $this->created['gallery_albums'][] = $newerAlbumId;
        $this->db->insert('gallery_photos', [
            'album_id' => $newerAlbumId, 'uploader_id' => (int) $user['id'], 'caption' => null,
            'filename' => 'b.jpg', 'thumbnail_filename' => 'b_thumb.jpg', 'mime_type' => 'image/jpeg',
            'size' => 1, 'width' => 1, 'height' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);

        $results = $service->listLatestPerContributor();
        $match = array_values(array_filter($results, static fn (array $r): bool => (int) $r['owner_id'] === (int) $user['id']));

        $this->assertCount(1, $match);
        $this->assertSame('Newer album', $match[0]['title']);
    }

    public function testArticlesCollapsesToLatestPerContributor(): void
    {
        $user = $this->createUser();
        $service = new ArticleService($this->db);

        $older = $service->create([
            'author_id' => $user['id'], 'category_id' => null, 'title' => 'Older article',
            'excerpt' => '', 'featured_image_url' => '', 'body' => 'body', 'publish_action' => 'now',
        ]);
        $this->created['articles'][] = $older['articleId'];
        $this->backdate('articles', $older['articleId'], '2020-01-01 00:00:00');

        $newer = $service->create([
            'author_id' => $user['id'], 'category_id' => null, 'title' => 'Newer article',
            'excerpt' => '', 'featured_image_url' => '', 'body' => 'body', 'publish_action' => 'now',
        ]);
        $this->created['articles'][] = $newer['articleId'];
        $this->backdate('articles', $newer['articleId'], '2020-06-01 00:00:00');

        $results = $service->listLatestPerContributor();
        $match = array_values(array_filter($results, static fn (array $r): bool => (int) $r['author_id'] === (int) $user['id']));

        $this->assertCount(1, $match);
        $this->assertSame('Newer article', $match[0]['title']);
    }

    public function testLinksCollapsesToLatestPerContributor(): void
    {
        $user = $this->createUser();
        $service = new LinkService($this->db);
        $service->createCategory('agg query test link cat ' . bin2hex(random_bytes(4)));
        $categoryId = (int) array_values(array_filter($service->listCategories(), static fn (array $c): bool => str_starts_with($c['name'], 'agg query test link cat')))[0]['id'];
        $this->created['link_categories'][] = $categoryId;

        $olderId = $service->createLink($categoryId, (int) $user['id'], 'Older link', 'https://example.test/older', '');
        $this->created['links'][] = $olderId;
        $this->backdate('links', $olderId, '2020-01-01 00:00:00');

        $newerId = $service->createLink($categoryId, (int) $user['id'], 'Newer link', 'https://example.test/newer', '');
        $this->created['links'][] = $newerId;
        $this->backdate('links', $newerId, '2020-06-01 00:00:00');

        $results = $service->listLatestPerContributor();
        $match = array_values(array_filter($results, static fn (array $r): bool => (int) $r['submitted_by'] === (int) $user['id']));

        $this->assertCount(1, $match);
        $this->assertSame('Newer link', $match[0]['title']);
    }
}
