<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Paid association events (C21.7, ADR 0111). Expand only: nothing existing changes.
 *
 * - `association_events`: a member price and a public price (null: free
 *   for members; members only), and the products checkout sells them as.
 * - `association_event_registrations`: which price was paid and its order.
 *   A paid registration is `held` until the order is paid.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('association_events', function (Blueprint $table): void {
            $table->unsignedInteger('member_price_cents')->nullable()->after('ce_course_code');
            $table->unsignedInteger('public_price_cents')->nullable()->after('member_price_cents');
            $table->foreignId('product_id')->nullable()->after('public_price_cents')->constrained('products')->nullOnDelete();
            $table->foreignId('member_product_id')->nullable()->after('product_id')->constrained('products')->nullOnDelete();
            $table->index('product_id');
            $table->index('member_product_id');
        });

        Schema::table('association_event_registrations', function (Blueprint $table): void {
            // member or public; null for a free registration.
            $table->string('price', 8)->nullable()->after('status');
            $table->foreignId('order_id')->nullable()->after('price')->constrained('orders')->nullOnDelete();
            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::table('association_event_registrations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('order_id');
            $table->dropColumn('price');
        });
        Schema::table('association_events', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('member_product_id');
            $table->dropConstrainedForeignId('product_id');
            $table->dropColumn(['member_price_cents', 'public_price_cents']);
        });
    }
};
