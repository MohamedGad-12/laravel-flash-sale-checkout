<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('holds', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('qty');
            $t->timestamp('expires_at')->index();
            $t->enum('status', ['active', 'expired', 'used', 'canceled'])->index();
            $t->timestamps();
            $t->index(['product_id', 'status']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('holds');
    }
};
