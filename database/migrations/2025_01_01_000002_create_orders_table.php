<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('hold_id')->constrained()->cascadeOnDelete();
            $t->enum('status', ['pending_payment', 'paid', 'canceled'])->index();
            $t->unsignedInteger('qty');
            $t->unsignedInteger('amount');
            $t->timestamps();
            $t->unique('hold_id');
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
