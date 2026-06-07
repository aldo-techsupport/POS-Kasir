<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name');
            $table->string('sku')->nullable();
            $table->unsignedBigInteger('price'); // dalam rupiah
            $table->string('store_id');
            $table->timestamps();
            $table->foreign('store_id')->references('id')->on('stores')->onDelete('cascade');
        });

        Schema::create('stocks', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('product_id');
            $table->string('branch_id');
            $table->unsignedInteger('quantity')->default(0);
            $table->unique(['product_id', 'branch_id']);
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            $table->foreign('branch_id')->references('id')->on('branches')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stocks');
        Schema::dropIfExists('products');
    }
};
