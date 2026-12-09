<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('moto_details')) {
            Schema::create('moto_details', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('variant_id')->unique();

                // Step 1/5: Présentation & Points clés
                $table->string('tagline')->nullable();
                $table->longText('presentation_text')->nullable();
                $table->string('display_price', 100)->nullable();
                $table->string('badge_label', 100)->nullable();
                $table->string('permit_label', 100)->nullable();
                $table->json('colors')->nullable();
                $table->string('cylindree', 100)->nullable();
                $table->string('puissance', 150)->nullable();
                $table->string('couple', 150)->nullable();
                $table->string('poids', 150)->nullable();
                $table->json('highlights')->nullable();

                // Step 2/5: Financement / LOA
                $table->boolean('enable_financing')->default(false);
                $table->string('financing_title')->nullable();
                $table->text('financing_subtitle')->nullable();
                $table->string('financing_monthly_price', 100)->nullable();
                $table->string('financing_duration', 191)->nullable();
                $table->text('financing_note')->nullable();

                // Step 3/5: Médias (Images, Galerie, Film, Manuel PDF)
                $table->string('hero_image')->nullable();
                $table->json('gallery_images')->nullable();
                $table->string('video_url', 500)->nullable();
                $table->string('video_file')->nullable();
                $table->string('manual_pdf')->nullable();

                // Step 4/5: Dans le détail (6 sections avec image + texte)
                $table->json('detail_sections')->nullable();

                // Step 5/5: Fiche technique (Moteur, Partie-cycle, Dimensions, Équipements)
                $table->json('specs')->nullable();

                $table->timestamps();

                $table->index('variant_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('moto_details');
    }
};
