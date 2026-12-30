<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // MariaDB and SQLite already use an unrestricted VARCHAR for kind.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE media_files DROP CONSTRAINT IF EXISTS media_files_kind_valid');
            DB::statement("ALTER TABLE media_files ADD CONSTRAINT media_files_kind_valid CHECK (kind IN ('KTP','CATEGORY','HERO','LOGO','FAVICON','PROMO_BANNER','ANNOUNCEMENT'))");
        }
    }

    public function down(): void
    {
        // Do not silently remove announcement data on rollback.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE media_files DROP CONSTRAINT IF EXISTS media_files_kind_valid');
            DB::statement("ALTER TABLE media_files ADD CONSTRAINT media_files_kind_valid CHECK (kind IN ('KTP','CATEGORY','HERO','LOGO','FAVICON','PROMO_BANNER'))");
        }
    }
};
