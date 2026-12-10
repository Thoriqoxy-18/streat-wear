<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('brand', 100)->nullable();
            $table->string('size', 50)->nullable();
            $table->enum('condition', ['brand_new', 'like_new', 'used_good', 'heavily_used'])
                ->default('used_good');
            $table->unsignedInteger('price');
            $table->unsignedInteger('original_price')->nullable();
            $table->boolean('is_negotiable')->default(true);
            $table->enum('status', ['pending', 'approved', 'rejected', 'sold', 'archived'])
                ->default('pending')->index();
            $table->json('images')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->unsignedInteger('view_count')->default(0);
            $table->softDeletes();
            $table->timestamps();

            $table->index(['seller_id', 'status']);
            $table->index(['category_id', 'status']);
            $table->index('brand');
            $table->index('price');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};