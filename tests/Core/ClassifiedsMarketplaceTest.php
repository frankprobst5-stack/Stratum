<?php

declare(strict_types=1);

namespace Tests\Core;

use Stratum\Modules\Classifieds\ClassifiedsController;
use Stratum\Modules\Classifieds\ClassifiedsService;
use Tests\TestCase;

final class ClassifiedsMarketplaceTest extends TestCase
{
    /** @var int[] */
    private array $listingIds = [];
    /** @var int[] */
    private array $categoryIds = [];

    protected function tearDown(): void
    {
        foreach ($this->listingIds as $id) {
            $this->db->execute('DELETE FROM ' . $this->db->table('classifieds_listings') . ' WHERE id = :id', ['id' => $id]);
        }
        foreach ($this->categoryIds as $id) {
            $this->db->execute('DELETE FROM ' . $this->db->table('classifieds_categories') . ' WHERE id = :id', ['id' => $id]);
        }

        parent::tearDown();
    }

    private function categoryId(ClassifiedsService $service): int
    {
        $name = 'marketplace test cat ' . bin2hex(random_bytes(4));
        $service->createCategory($name);
        $id = (int) array_values(array_filter($service->listCategories(), static fn (array $c): bool => $c['name'] === $name))[0]['id'];
        $this->categoryIds[] = $id;

        return $id;
    }

    public function testCreateListingSavesLocation(): void
    {
        $user = $this->createUser();
        $service = new ClassifiedsService($this->db, '/tmp');
        $categoryId = $this->categoryId($service);

        $listingId = $service->createListing($categoryId, (int) $user['id'], 'Location test listing', '', '10', null, 'Springfield, IL');
        $this->listingIds[] = $listingId;

        $listing = $service->findListing($listingId);

        $this->assertSame('Springfield, IL', $listing['location']);
    }

    public function testCreateListingLeavesLocationNullWhenOmitted(): void
    {
        $user = $this->createUser();
        $service = new ClassifiedsService($this->db, '/tmp');
        $categoryId = $this->categoryId($service);

        $listingId = $service->createListing($categoryId, (int) $user['id'], 'No location listing', '', '10', null);
        $this->listingIds[] = $listingId;

        $listing = $service->findListing($listingId);

        $this->assertNull($listing['location']);
    }

    /**
     * Confirms Contribution Cards Part 3's "Rule B" holds: unlike the
     * five aggregator modules, the marketplace page shows every active
     * listing individually — two ads from the same seller must both
     * appear, not collapse to one card.
     */
    public function testIndexShowsEveryListingIndividuallyNotCollapsedPerSeller(): void
    {
        $user = $this->createUser();
        $service = new ClassifiedsService($this->db, '/tmp');
        $categoryId = $this->categoryId($service);

        $firstTitle = 'Marketplace test listing one ' . bin2hex(random_bytes(4));
        $secondTitle = 'Marketplace test listing two ' . bin2hex(random_bytes(4));
        $this->listingIds[] = $service->createListing($categoryId, (int) $user['id'], $firstTitle, '', '5', null, 'Austin, TX');
        $this->listingIds[] = $service->createListing($categoryId, (int) $user['id'], $secondTitle, '', '15', null);

        $controller = new ClassifiedsController($this->app);
        $response = $controller->index($this->makeRequest('GET', '/classifieds'));
        $html = $response->body();

        $this->assertStringContainsString($firstTitle, $html);
        $this->assertStringContainsString($secondTitle, $html);
        $this->assertStringContainsString('Austin, TX', $html);
        $this->assertStringContainsString('$5.00', $html);
        $this->assertStringContainsString('$15.00', $html);
    }
}
