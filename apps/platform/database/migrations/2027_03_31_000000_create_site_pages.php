<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The public website on realpod.app (S22, ADR 0114): each page is a list of
 * typed sections (blocks) with English and Spanish text. The live version
 * and the editor's draft are kept apart, so the super admin can work on a
 * page without visitors seeing half-done changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_pages', function (Blueprint $table): void {
            $table->id();
            // home, for/agents, about, pricing … (the path without its leading slash; home is "home").
            $table->string('slug', 120)->unique();
            // home, audience, about, pricing, contact, blog or custom.
            $table->string('kind', 20);
            // Browser title and search description, per language: {"en": "…", "es": "…"}.
            $table->json('title');
            $table->json('description');
            // What visitors see, and the editor's unpublished version (null when nothing is waiting).
            $table->json('blocks');
            $table->json('draft_blocks')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('updated_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_pages');
    }
};
