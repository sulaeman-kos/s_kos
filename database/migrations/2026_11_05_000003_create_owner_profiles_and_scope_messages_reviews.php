<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('owner_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('business_name');
            $table->string('slug')->unique();
            $table->string('tagline')->nullable();
            $table->text('description')->nullable();
            $table->text('story')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('phone')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamps();
        });

        Schema::table('contact_messages', function (Blueprint $table) {
            $table->foreignId('owner_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            $table->foreignId('room_id')->nullable()->after('owner_id')->constrained()->nullOnDelete();
        });

        Schema::table('room_reviews', function (Blueprint $table) {
            $table->unsignedTinyInteger('environment_rating')->nullable()->after('rating');
        });
    }

    public function down(): void
    {
        Schema::table('room_reviews', function (Blueprint $table) {
            $table->dropColumn('environment_rating');
        });

        Schema::table('contact_messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('room_id');
            $table->dropConstrainedForeignId('owner_id');
        });

        Schema::dropIfExists('owner_profiles');
    }
};
