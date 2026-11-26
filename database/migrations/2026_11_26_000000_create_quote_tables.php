<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rates', function (Blueprint $table): void {
            $table->string('code')->primary();
            $table->string('label');
            $table->string('unit');
            $table->unsignedInteger('price');
        });

        Schema::create('quotes', function (Blueprint $table): void {
            $table->id();
            $table->string('client', 120);
            $table->string('project', 160);
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->unsignedSmallInteger('quantity');
            $table->json('lines');
            $table->unsignedBigInteger('total');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotes');
        Schema::dropIfExists('rates');
    }
};
