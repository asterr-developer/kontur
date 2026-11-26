<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120)->unique();
            $table->string('phone', 40)->nullable();
            $table->string('email', 180)->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('is_admin')->default(false);
        });

        Schema::table('quotes', function (Blueprint $table): void {
            $table->foreignId('client_id')->nullable()->constrained();
            $table->index('client_id');
            $table->json('constructions')->nullable();
            $table->json('discount')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('quotes', function (Blueprint $table): void {
            $table->dropIndex(['client_id']);
            $table->dropForeign(['client_id']);
            $table->dropColumn(['client_id', 'constructions', 'discount']);
        });
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_admin'));
        Schema::dropIfExists('clients');
    }
};
