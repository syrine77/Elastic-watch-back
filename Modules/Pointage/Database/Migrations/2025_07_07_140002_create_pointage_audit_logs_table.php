<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // ✅ CORRECTION: Vérifier si la table existe déjà
        if (!Schema::hasTable('pointage_audit_logs')) {
            Schema::create('pointage_audit_logs', function (Blueprint $table) {
                $table->id();
                
                // Référence au pointage
                $table->unsignedBigInteger('pointage_id')->comment('ID du pointage concerné');
                $table->unsignedBigInteger('user_id')->nullable()->comment('ID de l\'utilisateur qui a fait la modification');
                
                // Type d'action (étendu pour boutons)
                $table->enum('action', [
                    'CREATE', 'UPDATE', 'DELETE', 'CORRECT_ANOMALY', 'BULK_IMPORT',
                    'BUTTON_EXIT', 'RFID_ENTRY', 'RFID_EXIT' // ✅ NOUVEAU: Actions spécifiques
                ])->comment('Type d\'action effectuée');
                
                // Données avant/après
                $table->json('old_values')->nullable()->comment('Anciennes valeurs (JSON)');
                $table->json('new_values')->nullable()->comment('Nouvelles valeurs (JSON)');
                
                // Contexte de la modification
                $table->string('reason', 500)->nullable()->comment('Raison de la modification');
                $table->string('source', 100)->default('WEB')->comment('Source de la modification (WEB, API, DEVICE, etc.)');
                $table->ipAddress('ip_address')->nullable()->comment('Adresse IP de l\'utilisateur');
                $table->string('user_agent', 500)->nullable()->comment('User agent du navigateur');
                
                // ✅ NOUVEAU: Informations spécifiques aux pointages
                $table->string('rfid', 50)->nullable()->comment('RFID concerné');
                $table->enum('exit_type', ['RFID_CARD', 'BUTTON'])->nullable()->comment('Type de sortie');
                $table->unsignedBigInteger('port_id')->nullable()->comment('Port concerné');
                
                // Métadonnées
                $table->timestamp('created_at')->comment('Date de l\'action');
                
                // Index
                $table->index(['pointage_id'], 'idx_audit_pointage');
                $table->index(['user_id'], 'idx_audit_user');
                $table->index(['action'], 'idx_audit_action');
                $table->index(['created_at'], 'idx_audit_date');
                $table->index(['pointage_id', 'created_at'], 'idx_audit_pointage_date');
                $table->index(['rfid'], 'idx_audit_rfid'); // ✅ NOUVEAU
                $table->index(['exit_type'], 'idx_audit_exit_type'); // ✅ NOUVEAU
                
                // Clés étrangères
                $table->foreign('pointage_id')
                      ->references('id')
                      ->on('pointage_badges')
                      ->onDelete('cascade')
                      ->onUpdate('cascade');
                      
                $table->foreign('user_id')
                      ->references('id')
                      ->on('users')
                      ->onDelete('set null')
                      ->onUpdate('cascade');
                      
                $table->foreign('port_id')
                      ->references('id')
                      ->on('badge_ports')
                      ->onDelete('set null')
                      ->onUpdate('cascade');
            });
            
            DB::statement("ALTER TABLE pointage_audit_logs COMMENT 'Audit spécifique des modifications de pointages'");
            echo "✅ Table pointage_audit_logs créée avec succès\n";
        } else {
            echo "ℹ️ Table pointage_audit_logs existe déjà\n";
            $this->addMissingAuditColumns();
        }
    }
    
    private function addMissingAuditColumns()
    {
        // Ajouter les colonnes manquantes pour les boutons
        if (!Schema::hasColumn('pointage_audit_logs', 'rfid')) {
            Schema::table('pointage_audit_logs', function (Blueprint $table) {
                $table->string('rfid', 50)->nullable()->after('user_agent')->comment('RFID concerné');
                $table->index(['rfid'], 'idx_audit_rfid');
            });
            echo "✅ Colonne 'rfid' ajoutée à pointage_audit_logs\n";
        }
        
        if (!Schema::hasColumn('pointage_audit_logs', 'exit_type')) {
            Schema::table('pointage_audit_logs', function (Blueprint $table) {
                $table->enum('exit_type', ['RFID_CARD', 'BUTTON'])->nullable()->after('rfid')->comment('Type de sortie');
                $table->index(['exit_type'], 'idx_audit_exit_type');
            });
            echo "✅ Colonne 'exit_type' ajoutée à pointage_audit_logs\n";
        }
        
        if (!Schema::hasColumn('pointage_audit_logs', 'port_id')) {
            Schema::table('pointage_audit_logs', function (Blueprint $table) {
                $table->unsignedBigInteger('port_id')->nullable()->after('exit_type')->comment('Port concerné');
                $table->foreign('port_id')->references('id')->on('badge_ports')->onDelete('set null');
            });
            echo "✅ Colonne 'port_id' ajoutée à pointage_audit_logs\n";
        }
        
        // Étendre l'enum action si nécessaire
        $this->extendActionEnum();
    }
    
    private function extendActionEnum()
    {
        try {
            $existingActions = DB::select("SHOW COLUMNS FROM pointage_audit_logs WHERE Field = 'action'")[0]->Type;
            $newActions = ['BUTTON_EXIT', 'RFID_ENTRY', 'RFID_EXIT'];
            
            $needsUpdate = false;
            foreach ($newActions as $action) {
                if (strpos($existingActions, $action) === false) {
                    $needsUpdate = true;
                    break;
                }
            }
            
            if ($needsUpdate) {
                $allActions = implode("','", [
                    'CREATE', 'UPDATE', 'DELETE', 'CORRECT_ANOMALY', 'BULK_IMPORT',
                    'BUTTON_EXIT', 'RFID_ENTRY', 'RFID_EXIT'
                ]);
                
                DB::statement("ALTER TABLE pointage_audit_logs MODIFY COLUMN action ENUM('{$allActions}')");
                echo "✅ Enum 'action' étendu avec les nouveaux types\n";
            }
        } catch (\Exception $e) {
            echo "⚠️ Erreur lors de l'extension de action: " . $e->getMessage() . "\n";
        }
    }

    public function down()
    {
        Schema::dropIfExists('pointage_audit_logs');
    }
};