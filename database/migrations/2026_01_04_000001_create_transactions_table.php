<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('bank');
            $table->string('reference');
            $table->decimal('amount', 15, 2);
            $table->string('currency', 3)->default('SAR');
            $table->timestamp('transacted_at');
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['bank', 'reference']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
