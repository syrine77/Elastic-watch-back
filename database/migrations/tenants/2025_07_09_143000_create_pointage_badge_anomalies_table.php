<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreatePointageBadgeAnomaliesTable extends Migration
{
    public function up()
    {
        // ✅ CORRECTION: Vérifier si la table existe déjà
        if (!Schema::hasTable('pointage_badge_anomalies')) {
            Schema::create('pointage_badge_anomalies', function (Blueprint $table) {
                $table->id();
                
                // ✅ MODIFIÉ: badge_id nullable pour les boutons
                $table->unsignedBigInteger('badge_id')->nullable()->comment('ID du badge (null pour boutons)');
                $table->unsignedBigInteger('user_id')->nullable();
                $table->timestamp('date');
                $table->enum('sens', ['in', 'out']);
                $table->unsignedBigInteger('port');
                $table->text('description')->nullable();
                
                // ✅ NOUVEAU: Colonnes pour différencier RFID/Bouton
                $table->string('rfid', 50)->nullable()->comment('RFID de la carte ou BUTTON_EXIT');
                $table->enum('exit_type', ['RFID_CARD', 'BUTTON'])->nullable()->comment('Type de sortie: carte RFID ou bouton');
                
                // Champs spécifiques aux anomalies (étendus pour les boutons)
                $table->enum('anomaly_type', [
                    // Anomalies RFID existantes
                    'DUPLICATE_TIME', 
                    'TOO_CLOSE_TIME', 
                    'FIRST_EXIT', 
                    'SEQUENCE_ERROR', 
                    'LATE_ENTRY',
                    'CONSECUTIVE_SAME_ACTION',
                    'USER_MULTI_BADGE_CONSECUTIVE',
                    'USER_FIRST_EXIT',
                    'VERY_EARLY_ENTRY',
                    'WEEKEND_ACCESS',
                    
                    // ✅ NOUVEAU: Anomalies spécifiques aux boutons
                    'BUTTON_OVERUSE',           // Trop d'utilisations du bouton
                    'BUTTON_RUSH_HOUR',         // Utilisation pendant les heures de pointe
                    'BUTTON_UNUSUAL_HOUR',      // Utilisation à des heures inhabituelles
                    'MANUAL_CORRECTION'         // Correction manuelle
                ]);
                $table->json('anomaly_details'); // Détails complets des anomalies
                $table->enum('severity', ['LOW', 'MEDIUM', 'HIGH']);
                $table->enum('status', [
                    'PENDING', 
                    'APPROVED', 
                    'REJECTED', 
                    'MODIFIED',
                    'CORRECTED_AS_ANOMALY'  // ✅ NOUVEAU: Pour les corrections en anomalies
                ])->default('PENDING');
                
                // Champs de correction
                $table->timestamp('corrected_at')->nullable();
                $table->text('correction_reason')->nullable();
                $table->unsignedBigInteger('corrected_by')->nullable();
                
                $table->timestamps();
                
                // ✅ MODIFIÉ: Clés étrangères avec badge_id nullable
                $table->foreign('badge_id')->references('id')->on('badges')->onDelete('set null'); // set null au lieu de cascade
                $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
                $table->foreign('port')->references('id')->on('badge_ports')->onDelete('cascade');
                $table->foreign('corrected_by')->references('id')->on('users')->onDelete('set null');
                
                // ✅ NOUVEAUX: Index pour optimiser les requêtes
                $table->index(['badge_id', 'date']);
                $table->index(['status', 'severity']);
                $table->index('anomaly_type');
                $table->index(['rfid']); // ✅ NOUVEAU
                $table->index(['exit_type']); // ✅ NOUVEAU
                $table->index(['exit_type', 'date']); // ✅ NOUVEAU
                $table->index(['rfid', 'date']); // ✅ NOUVEAU
                $table->index(['anomaly_type', 'exit_type']); // ✅ NOUVEAU
            });
            
            echo "✅ Table pointage_badge_anomalies créée avec succès\n";
        } else {
            echo "ℹ️ Table pointage_badge_anomalies existe déjà\n";
            
            // ✅ NOUVEAU: Ajouter les colonnes manquantes si la table existe
            $this->addMissingAnomalyColumns();
        }
    }
    
    /**
     * ✅ NOUVELLE MÉTHODE: Ajouter les colonnes manquantes
     */
    private function addMissingAnomalyColumns()
    {
        // Modifier badge_id pour qu'il soit nullable
        $badgeIdColumn = DB::select("SHOW COLUMNS FROM pointage_badge_anomalies WHERE Field = 'badge_id'");
        if (!empty($badgeIdColumn) && $badgeIdColumn[0]->Null === 'NO') {
            Schema::table('pointage_badge_anomalies', function (Blueprint $table) {
                $table->unsignedBigInteger('badge_id')->nullable()->change();
            });
            echo "✅ Colonne 'badge_id' modifiée pour être nullable\n";
        }
        
        // Ajouter la colonne rfid si elle n'existe pas
        if (!Schema::hasColumn('pointage_badge_anomalies', 'rfid')) {
            Schema::table('pointage_badge_anomalies', function (Blueprint $table) {
                $table->string('rfid', 50)->nullable()->after('description')->comment('RFID de la carte ou BUTTON_EXIT');
                $table->index(['rfid'], 'idx_anomaly_rfid');
                $table->index(['rfid', 'date'], 'idx_anomaly_rfid_date');
            });
            echo "✅ Colonne 'rfid' ajoutée à pointage_badge_anomalies\n";
        }
        
        // Ajouter la colonne exit_type si elle n'existe pas
        if (!Schema::hasColumn('pointage_badge_anomalies', 'exit_type')) {
            Schema::table('pointage_badge_anomalies', function (Blueprint $table) {
                $table->enum('exit_type', ['RFID_CARD', 'BUTTON'])->nullable()->after('rfid')->comment('Type de sortie');
                $table->index(['exit_type'], 'idx_anomaly_exit_type');
                $table->index(['exit_type', 'date'], 'idx_anomaly_exit_type_date');
                $table->index(['anomaly_type', 'exit_type'], 'idx_anomaly_type_exit_type');
            });
            echo "✅ Colonne 'exit_type' ajoutée à pointage_badge_anomalies\n";
        }
        
        // Étendre l'enum anomaly_type pour inclure les nouveaux types
        $this->extendAnomalyTypeEnum();
        
        // Étendre l'enum status pour inclure le nouveau statut
        $this->extendStatusEnum();
    }
    
    /**
     * ✅ NOUVELLE MÉTHODE: Étendre l'enum anomaly_type
     */
    private function extendAnomalyTypeEnum()
    {
        try {
            $newTypes = [
                'CONSECUTIVE_SAME_ACTION',
                'USER_MULTI_BADGE_CONSECUTIVE', 
                'USER_FIRST_EXIT',
                'VERY_EARLY_ENTRY',
                'WEEKEND_ACCESS',
                'BUTTON_OVERUSE',
                'BUTTON_RUSH_HOUR', 
                'BUTTON_UNUSUAL_HOUR',
                'MANUAL_CORRECTION'
            ];
            
            // Vérifier les types existants
            $existingTypes = DB::select("SHOW COLUMNS FROM pointage_badge_anomalies WHERE Field = 'anomaly_type'")[0]->Type;
            
            $needsUpdate = false;
            foreach ($newTypes as $type) {
                if (strpos($existingTypes, $type) === false) {
                    $needsUpdate = true;
                    break;
                }
            }
            
            if ($needsUpdate) {
                $allTypes = implode("','", [
                    'DUPLICATE_TIME', 'TOO_CLOSE_TIME', 'FIRST_EXIT', 'SEQUENCE_ERROR', 'LATE_ENTRY',
                    'CONSECUTIVE_SAME_ACTION', 'USER_MULTI_BADGE_CONSECUTIVE', 'USER_FIRST_EXIT', 
                    'VERY_EARLY_ENTRY', 'WEEKEND_ACCESS', 'BUTTON_OVERUSE', 'BUTTON_RUSH_HOUR', 
                    'BUTTON_UNUSUAL_HOUR', 'MANUAL_CORRECTION'
                ]);
                
                DB::statement("ALTER TABLE pointage_badge_anomalies MODIFY COLUMN anomaly_type ENUM('{$allTypes}')");
                echo "✅ Enum 'anomaly_type' étendu avec les nouveaux types\n";
            }
        } catch (\Exception $e) {
            echo "⚠️ Erreur lors de l'extension de anomaly_type: " . $e->getMessage() . "\n";
        }
    }
    
    /**
     * ✅ NOUVELLE MÉTHODE: Étendre l'enum status
     */
    private function extendStatusEnum()
    {
        try {
            $existingStatus = DB::select("SHOW COLUMNS FROM pointage_badge_anomalies WHERE Field = 'status'")[0]->Type;
            
            if (strpos($existingStatus, 'CORRECTED_AS_ANOMALY') === false) {
                $allStatus = implode("','", [
                    'PENDING', 'APPROVED', 'REJECTED', 'MODIFIED', 'CORRECTED_AS_ANOMALY'
                ]);
                
                DB::statement("ALTER TABLE pointage_badge_anomalies MODIFY COLUMN status ENUM('{$allStatus}') DEFAULT 'PENDING'");
                echo "✅ Enum 'status' étendu avec CORRECTED_AS_ANOMALY\n";
            }
        } catch (\Exception $e) {
            echo "⚠️ Erreur lors de l'extension de status: " . $e->getMessage() . "\n";
        }
    }

    public function down()
    {
        Schema::dropIfExists('pointage_badge_anomalies');
    }
}