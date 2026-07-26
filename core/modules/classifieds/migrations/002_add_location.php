<?php

declare(strict_types=1);

use Stratum\Core\Database;
use Stratum\Core\Migration;

/**
 * Free-text location (e.g. "Springfield, IL"), not structured city/zip
 * columns — matching this app's existing preference for simple schemas
 * over structured geo data elsewhere. Backs the Classifieds marketplace
 * card's location line (Contribution Cards Part 3, "Rule B").
 */
return new class implements Migration {
    public function up(Database $db): void
    {
        $db->execute(
            'ALTER TABLE ' . $db->table('classifieds_listings') . '
             ADD COLUMN location VARCHAR(191) NULL AFTER price'
        );
    }

    public function down(Database $db): void
    {
        $db->execute('ALTER TABLE ' . $db->table('classifieds_listings') . ' DROP COLUMN location');
    }
};
