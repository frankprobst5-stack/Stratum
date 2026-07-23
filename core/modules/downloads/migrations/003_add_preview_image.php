<?php

declare(strict_types=1);

use Stratum\Core\Database;
use Stratum\Core\Migration;

/**
 * A listing thumbnail, distinct from the download's own file — the
 * 'file' input on the upload form already accepts images among its
 * allowed types, but that's the thing being distributed, not a preview
 * of it. Same shape as articles' featured_image_url (2026-07-23).
 */
return new class implements Migration {
    public function up(Database $db): void
    {
        $db->execute(
            'ALTER TABLE ' . $db->table('downloads_files') . '
             ADD COLUMN preview_image_url VARCHAR(500) NULL AFTER description'
        );
    }

    public function down(Database $db): void
    {
        $db->execute('ALTER TABLE ' . $db->table('downloads_files') . ' DROP COLUMN preview_image_url');
    }
};
