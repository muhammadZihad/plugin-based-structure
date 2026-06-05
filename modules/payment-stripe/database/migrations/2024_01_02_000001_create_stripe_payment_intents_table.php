<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stripe_payment_intents', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('order_id');
            $t->string('intent_id')->unique();
            $t->string('status');
            $t->integer('amount_cents');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stripe_payment_intents');
    }
};
