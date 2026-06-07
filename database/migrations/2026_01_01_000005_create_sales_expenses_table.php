<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('invoice')->unique();
            $table->string('branch_id');
            $table->string('cashier_id');
            $table->unsignedBigInteger('total');
            $table->unsignedBigInteger('paid');
            $table->bigInteger('change');
            $table->timestamps();
            $table->foreign('branch_id')->references('id')->on('branches')->onDelete('cascade');
            $table->foreign('cashier_id')->references('id')->on('users');
        });

        Schema::create('sale_items', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('sale_id');
            $table->string('product_id');
            $table->string('name'); // snapshot nama produk
            $table->unsignedBigInteger('price');
            $table->unsignedInteger('qty');
            $table->unsignedBigInteger('subtotal');
            $table->foreign('sale_id')->references('id')->on('sales')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('products');
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('branch_id');
            $table->string('category'); // Modal | Gaji | Operasional | Lainnya
            $table->string('note')->nullable();
            $table->unsignedBigInteger('amount');
            $table->timestamps();
            $table->foreign('branch_id')->references('id')->on('branches')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
    }
};
