<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotes', function (Blueprint $table): void {
            $table->foreignId('series_id')->nullable()->constrained('quotes');
            $table->unsignedInteger('version')->default(1);
            $table->unique(['series_id', 'version']);
            $table->string('state', 16)->default('published');
            $table->unsignedInteger('edit_version')->default(0);
            $table->json('configuration')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->string('share_token', 48)->nullable()->unique();
            $table->timestamp('share_expires_at')->nullable();
            $table->string('decision', 16)->nullable();
            $table->text('decision_comment')->nullable();
            $table->timestamp('decided_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('quotes', function (Blueprint $table): void {
            $table->dropForeign(['series_id']);
            $table->dropUnique(['series_id', 'version']);
            $table->dropUnique(['share_token']);
            $table->dropColumn(['series_id', 'version', 'state', 'edit_version', 'configuration', 'published_at', 'share_token', 'share_expires_at', 'decision', 'decision_comment', 'decided_at']);
        });
    }
};
