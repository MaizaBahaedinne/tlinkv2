<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('showcase_pages', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 50)->unique(); // tlink, messenger, store, academy, ou périmètre du projet
            $table->json('content');
            $table->string('color', 7)->nullable();
            $table->string('cover_path')->nullable();
            $table->json('gallery')->nullable();
            $table->json('partner_ids')->nullable();
            $table->json('news_ids')->nullable();
            $table->json('event_ids')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        // Page d'où vient le message ; null pour le formulaire général du site.
        Schema::table('contact_messages', function (Blueprint $table): void {
            $table->string('showcase', 50)->nullable()->index()->after('locale');
        });
    }

    public function down(): void
    {
        Schema::table('contact_messages', function (Blueprint $table): void {
            $table->dropIndex(['showcase']);
            $table->dropColumn('showcase');
        });

        Schema::dropIfExists('showcase_pages');
    }
};
