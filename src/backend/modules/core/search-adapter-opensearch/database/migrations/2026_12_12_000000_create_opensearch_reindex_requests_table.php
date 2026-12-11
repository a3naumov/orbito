<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('opensearch_reindex_requests', static function (Blueprint $table): void {
            $table->id();
            $table->string('resource');
            $table->string('document_id');
            $table->timestampTz('created_at')->useCurrent();
            $table->unique(['resource', 'document_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('opensearch_reindex_requests');
    }
};
