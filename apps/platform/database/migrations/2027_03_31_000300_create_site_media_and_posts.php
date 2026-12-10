<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The website's media library and blog (S22, A22.3). Images are re-drawn
 * as WebP on upload and carry alt text in English and Spanish; posts have
 * their words in both languages and are drafts until published. Both are
 * soft-deleted, so removing one can be undone.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_media', function (Blueprint $table): void {
            $table->id();
            $table->string('path', 200);
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->unsignedInteger('bytes');
            // What the picture shows, for people who can't see it: {"en": "…", "es": "…"}.
            $table->json('alt');
            $table->foreignId('uploaded_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('site_posts', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->json('title');
            $table->json('summary');
            // Plain text: paragraphs, "## " headings and "- " list lines.
            $table->json('body');
            $table->foreignId('cover_media_id')->nullable()->index()->constrained('site_media')->nullOnDelete();
            // draft or published.
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->foreignId('updated_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_posts');
        Schema::dropIfExists('site_media');
    }
};
