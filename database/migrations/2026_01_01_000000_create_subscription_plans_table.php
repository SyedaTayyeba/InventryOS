<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Starter, Business, Enterprise
            $table->string('slug')->unique();
            $table->unsignedInteger('max_warehouses');
            $table->unsignedInteger('max_products');
            $table->unsignedInteger('max_users');
            $table->decimal('monthly_price', 10, 2);
            $table->json('features')->nullable(); // barcode_scanning, advanced_reports, etc.
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_plans');
    }
};
