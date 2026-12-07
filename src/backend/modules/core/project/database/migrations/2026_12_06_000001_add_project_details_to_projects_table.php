<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', static function (Blueprint $table): void {
            $table->string('key', 10)->after('name');
            $table->text('description')->nullable()->after('key');
            $table->unique(['user_id', 'key'], 'projects_user_id_key_unique');
        });
    }

    public function down(): void
    {
        Schema::table('projects', static function (Blueprint $table): void {
            $table->dropUnique('projects_user_id_key_unique');
            $table->dropColumn(['key', 'description']);
        });
    }
};
