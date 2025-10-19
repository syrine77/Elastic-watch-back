<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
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
        // ✅ CORRECTION: Vérifier si la table existe déjà avant de la créer
        if (!Schema::hasTable('pointage_badges')) {
            Schema::create('pointage_badges', function (Blueprint $table) {
                $table->id();
                
                // Relations
                $table->unsignedBigInteger('user_id')->nullable()->comment('ID de l\'utilisateur qui a fait le pointage');
                $table->unsignedBigInteger('badge_id')->nullable()->comment('ID du badge utilisé pour le pointage'); // ✅ MODIFIÉ: nullable pour boutons
                $table->unsignedBigInteger('port')->nullable()->comment('ID du port/porte utilisé');
                
                // Données du pointage
                $table->datetime('date')->comment('Date et heure du pointage');
                $table->enum('sens', ['ENTREE', 'SORTIE', 'IN', 'OUT'])->comment('Sens du pointage');
                $table->text('description')->nullable()->comment('Description ou commentaire du pointage');
                
                // ✅ NOUVEAU: Ajout du champ RFID et exit_type directement
                $table->string('rfid', 50)->nullable()->comment('RFID de la carte ou BUTTON_EXIT');
                $table->enum('exit_type', ['RFID_CARD', 'BUTTON'])->nullable()->comment('Type de sortie: carte RFID ou bouton');
                
                // Métadonnées de gestion
                $table->integer('nbr_update')->default(0)->comment('Nombre de modifications apportées');
                $table->boolean('edited')->default(false)->comment('Indique si le pointage a été modifié');
                
                // Timestamps et soft delete
                $table->timestamps();
                $table->softDeletes();
                
                // Index pour les performances
                $table->index(['user_id', 'date'], 'idx_pointage_user_date');
                $table->index(['badge_id', 'date'], 'idx_pointage_badge_date');
                $table->index(['port', 'date'], 'idx_pointage_port_date');
                $table->index(['date'], 'idx_pointage_date');
                $table->index(['sens'], 'idx_pointage_sens');
                $table->index(['edited'], 'idx_pointage_edited');
                $table->index(['deleted_at'], 'idx_pointage_deleted');
                $table->index(['rfid'], 'idx_pointage_rfid'); // ✅ NOUVEAU
                $table->index(['exit_type'], 'idx_pointage_exit_type'); // ✅ NOUVEAU
                
                // Index composé pour les recherches fréquentes
                $table->index(['date', 'sens'], 'idx_pointage_date_sens');
                $table->index(['user_id', 'date', 'sens'], 'idx_pointage_user_date_sens');
                $table->index(['rfid', 'date'], 'idx_pointage_rfid_date'); // ✅ NOUVEAU
                $table->index(['exit_type', 'date'], 'idx_pointage_exit_type_date'); // ✅ NOUVEAU
                
                // Clés étrangères (modifiées pour être optionnelles)
                $table->foreign('user_id')
                      ->references('id')
                      ->on('users')
                      ->onDelete('set null')
                      ->onUpdate('cascade');
                      
                // ✅ MODIFIÉ: badge_id peut être null pour les boutons
                $table->foreign('badge_id')
                      ->references('id')
                      ->on('badges')
                      ->onDelete('set null') // ✅ CHANGÉ: set null au lieu de cascade
                      ->onUpdate('cascade');
                      
                $table->foreign('port')
                      ->references('id')
                      ->on('badge_ports')
                      ->onDelete('set null')
                      ->onUpdate('cascade');
            });
            
            // Ajouter un commentaire sur la table
            DB::statement("ALTER TABLE pointage_badges COMMENT 'Table des pointages de badges - historique complet des passages RFID et boutons'");
            
            echo "✅ Table pointage_badges créée avec succès\n";
        } else {
            echo "ℹ️ Table pointage_badges existe déjà\n";
            
            // ✅ NOUVEAU: Si la table existe, ajouter les colonnes manquantes
            $this->addMissingColumns();
        }
    }

    /**
     * ✅ NOUVELLE MÉTHODE: Ajouter les colonnes manquantes à une table existante
     */
    private function addMissingColumns()
    {
        // Ajouter la colonne rfid si elle n'existe pas
        if (!Schema::hasColumn('pointage_badges', 'rfid')) {
            Schema::table('pointage_badges', function (Blueprint $table) {
                $table->string('rfid', 50)->nullable()->after('description')->comment('RFID de la carte ou BUTTON_EXIT');
                $table->index(['rfid'], 'idx_pointage_rfid');
                $table->index(['rfid', 'date'], 'idx_pointage_rfid_date');
            });
            echo "✅ Colonne 'rfid' ajoutée à pointage_badges\n";
        }
        
        // Ajouter la colonne exit_type si elle n'existe pas
        if (!Schema::hasColumn('pointage_badges', 'exit_type')) {
            Schema::table('pointage_badges', function (Blueprint $table) {
                $table->enum('exit_type', ['RFID_CARD', 'BUTTON'])->nullable()->after('rfid')->comment('Type de sortie: carte RFID ou bouton');
                $table->index(['exit_type'], 'idx_pointage_exit_type');
                $table->index(['exit_type', 'date'], 'idx_pointage_exit_type_date');
            });
            echo "✅ Colonne 'exit_type' ajoutée à pointage_badges\n";
        }
        
        // Modifier badge_id pour qu'il soit nullable si ce n'est pas déjà le cas
        $columns = Schema::getColumnListing('pointage_badges');
        $badgeIdColumn = DB::select("SHOW COLUMNS FROM pointage_badges WHERE Field = 'badge_id'");
        
        if (!empty($badgeIdColumn) && $badgeIdColumn[0]->Null === 'NO') {
            Schema::table('pointage_badges', function (Blueprint $table) {
                $table->unsignedBigInteger('badge_id')->nullable()->change();
            });
            echo "✅ Colonne 'badge_id' modifiée pour être nullable\n";
        }
        
        // Mettre à jour les données existantes
        $this->updateExistingData();
    }
    
    /**
     * ✅ NOUVELLE MÉTHODE: Mettre à jour les données existantes
     */
    private function updateExistingData()
    {
        if (Schema::hasColumn('pointage_badges', 'rfid') && Schema::hasColumn('pointage_badges', 'exit_type')) {
            
            // Mettre à jour les pointages normaux avec badge_id
            $updatedNormal = DB::table('pointage_badges')
                ->join('badges', 'pointage_badges.badge_id', '=', 'badges.id')
                ->whereNull('pointage_badges.rfid')
                ->update([
                    'pointage_badges.rfid' => DB::raw('badges.rfid'),
                    'pointage_badges.exit_type' => DB::raw("CASE WHEN pointage_badges.sens IN ('SORTIE', 'OUT') THEN 'RFID_CARD' ELSE NULL END")
                ]);
            
            // Mettre à jour les pointages par bouton (si ils existent déjà)
            $updatedButton = DB::table('pointage_badges')
                ->whereNull('badge_id')
                ->where('description', 'like', '%bouton%')
                ->update([
                    'rfid' => 'BUTTON_EXIT',
                    'exit_type' => 'BUTTON'
                ]);
            
            if ($updatedNormal > 0 || $updatedButton > 0) {
                echo "✅ Données existantes mises à jour: {$updatedNormal} RFID, {$updatedButton} boutons\n";
            }
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('pointage_badges');
    }
};