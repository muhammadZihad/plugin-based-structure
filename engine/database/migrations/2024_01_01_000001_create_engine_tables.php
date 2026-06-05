<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t): void {
            $t->id();
            $t->string('email')->unique();
            $t->string('name');
            $t->string('password')->nullable();
            $t->string('external_provider')->nullable();
            $t->string('external_id')->nullable();
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('personal_access_tokens', function (Blueprint $t): void {
            $t->id();
            $t->morphs('tokenable');
            $t->string('name');
            $t->string('token', 64)->unique();
            $t->text('abilities')->nullable();
            $t->timestamp('last_used_at')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->timestamps();
        });

        Schema::create('products', function (Blueprint $t): void {
            $t->id();
            $t->string('sku')->unique();
            $t->string('name');
            $t->text('description')->nullable();
            $t->integer('price_cents');
            $t->string('currency', 3)->default('USD');
            $t->integer('stock')->default(0);
            $t->timestamps();
        });

        Schema::create('product_meta', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('meta_key');
            $t->text('meta_value')->nullable();
            $t->timestamps();
            $t->unique(['product_id', 'meta_key']);
        });

        Schema::create('carts', function (Blueprint $t): void {
            $t->id();
            $t->string('token')->unique();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('cart_items', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained();
            $t->integer('quantity');
            $t->integer('unit_price_cents');
            $t->timestamps();
        });

        Schema::create('orders', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('status');
            $t->integer('total_cents');
            $t->string('currency', 3)->default('USD');
            $t->string('payment_gateway');
            $t->string('payment_reference')->nullable();
            $t->timestamps();
        });

        Schema::create('order_items', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained();
            $t->string('sku');
            $t->string('name');
            $t->integer('quantity');
            $t->integer('unit_price_cents');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('carts');
        Schema::dropIfExists('product_meta');
        Schema::dropIfExists('products');
        Schema::dropIfExists('personal_access_tokens');
        Schema::dropIfExists('users');
    }
};
