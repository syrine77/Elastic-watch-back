<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Créer la table affectation_badges si elle n'existe pas
        if (!Schema::hasTable('affectation_badges')) {
            Schema::create('affectation_badges', function (Blueprint $table) {
                $table->id();
                $table->foreignId('badge_id')->constrained('badges')->onDelete('cascade');
                $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
                $table->string('description')->nullable(); // Pour les affectations externes
                $table->datetime('date_affectation');
                $table->datetime('date_fin_affectation')->nullable();
                $table->text('commentaire')->nullable();
                $table->timestamps();
                $table->softDeletes();
                
                // Index pour optimiser les performances
                $table->index(['badge_id', 'date_fin_affectation']);
                $table->index(['user_id', 'date_fin_affectation']);
            });
        } else {
            // Si la table existe mais manque des colonnes, les ajouter
            Schema::table('affectation_badges', function (Blueprint $table) {
                if (!Schema::hasColumn('affectation_badges', 'badge_id')) {
                    $table->foreignId('badge_id')->constrained('badges')->onDelete('cascade');
                }
                
                if (!Schema::hasColumn('affectation_badges', 'user_id')) {
                    $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
                }
                
                if (!Schema::hasColumn('affectation_badges', 'description')) {
                    $table->string('description')->nullable();
                }
                
                if (!Schema::hasColumn('affectation_badges', 'date_affectation')) {
                    $table->datetime('date_affectation');
                }
                
                if (!Schema::hasColumn('affectation_badges', 'date_fin_affectation')) {
                    $table->datetime('date_fin_affectation')->nullable();
                }
                
                if (!Schema::hasColumn('affectation_badges', 'commentaire')) {
                    $table->text('commentaire')->nullable();
                }
                
                if (!Schema::hasColumn('affectation_badges', 'deleted_at')) {
                    $table->softDeletes();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('affectation_badges');
    }
};