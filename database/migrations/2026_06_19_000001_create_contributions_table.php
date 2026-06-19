<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contributions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('repo')->index();
            $table->string('actor_login');
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('type');
            $table->string('external_ref');
            $table->string('target_ref')->nullable();
            $table->timestamp('occurred_at');
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['repo', 'type', 'external_ref']);
            $table->index(['occurred_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contributions');
    }
};
