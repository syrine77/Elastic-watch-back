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
        if (!Schema::hasTable('pointage_system_logs')) {
            Schema::create('pointage_system_logs', function (Blueprint $table) {
                $table->id();
                
                // Identification de la source
                $table->string('device_id', 100)->nullable()->comment('ID du device/terminal');
                $table->string('source_type', 50)->default('SYSTEM')->comment('Type de source (DEVICE, WEB, API, SYSTEM)');
                $table->ipAddress('ip_address')->nullable()->comment('Adresse IP source');
                
                // Niveau et message
                $table->enum('level', ['DEBUG', 'INFO', 'WARNING', 'ERROR', 'CRITICAL'])
                      ->default('INFO')
                      ->comment('Niveau de log');
                $table->string('event_type', 100)->comment('Type d\'événement');
                $table->text('message')->comment('Message du log');
                
                // Contexte et données
                $table->json('context')->nullable()->comment('Données contextuelles (JSON)');
                $table->json('metadata')->nullable()->comment('Métadonnées additionnelles');
                
                // Relations optionnelles
                $table->unsignedBigInteger('user_id')->nullable()->comment('Utilisateur concerné');
                $table->unsignedBigInteger('badge_id')->nullable()->comment('Badge concerné');
                $table->unsignedBigInteger('pointage_id')->nullable()->comment('Pointage concerné');
                
                // ✅ NOUVEAU: Informations spécifiques aux boutons
                $table->string('rfid', 50)->nullable()->comment('RFID concerné ou BUTTON_EXIT');
                $table->enum('exit_type', ['RFID_CARD', 'BUTTON'])->nullable()->comment('Type de sortie logué');
                
                // Timing
                $table->timestamp('logged_at')->comment('Timestamp exact du log');
                $table->timestamp('created_at')->nullable();
                
                // Index pour performance
                $table->index(['device_id'], 'idx_logs_device');
                $table->index(['level'], 'idx_logs_level');
                $table->index(['event_type'], 'idx_logs_event');
                $table->index(['logged_at'], 'idx_logs_date');
                $table->index(['source_type'], 'idx_logs_source');
                $table->index(['user_id'], 'idx_logs_user');
                $table->index(['badge_id'], 'idx_logs_badge');
                $table->index(['pointage_id'], 'idx_logs_pointage');
                $table->index(['rfid'], 'idx_logs_rfid'); // ✅ NOUVEAU
                $table->index(['exit_type'], 'idx_logs_exit_type'); // ✅ NOUVEAU
                
                // Index composés pour recherches fréquentes
                $table->index(['device_id', 'logged_at'], 'idx_logs_device_date');
                $table->index(['level', 'logged_at'], 'idx_logs_level_date');
                $table->index(['event_type', 'logged_at'], 'idx_logs_event_date');
                $table->index(['exit_type', 'logged_at'], 'idx_logs_exit_type_date'); // ✅ NOUVEAU
                
                // Clés étrangères (avec SET NULL pour éviter les suppressions en cascade)
                $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
                $table->foreign('badge_id')->references('id')->on('badges')->onDelete('set null');
                $table->foreign('pointage_id')->references('id')->on('pointage_badges')->onDelete('set null');
            });
            
            DB::statement("ALTER TABLE pointage_system_logs COMMENT 'Logs système spécifiques au pointage'");
            echo "✅ Table pointage_system_logs créée avec succès\n";
        } else {
            echo "ℹ️ Table pointage_system_logs existe déjà\n";
            $this->addMissingLogColumns();
        }
    }
    
    private function addMissingLogColumns()
    {
        if (!Schema::hasColumn('pointage_system_logs', 'rfid')) {
            Schema::table('pointage_system_logs', function (Blueprint $table) {
                $table->string('rfid', 50)->nullable()->after('pointage_id')->comment('RFID concerné ou BUTTON_EXIT');
                $table->index(['rfid'], 'idx_logs_rfid');
            });
            echo "✅ Colonne 'rfid' ajoutée à pointage_system_logs\n";
        }
        
        if (!Schema::hasColumn('pointage_system_logs', 'exit_type')) {
            Schema::table('pointage_system_logs', function (Blueprint $table) {
                $table->enum('exit_type', ['RFID_CARD', 'BUTTON'])->nullable()->after('rfid')->comment('Type de sortie logué');
                $table->index(['exit_type'], 'idx_logs_exit_type');
                $table->index(['exit_type', 'logged_at'], 'idx_logs_exit_type_date');
            });
            echo "✅ Colonne 'exit_type' ajoutée à pointage_system_logs\n";
        }
    }

    public function down()
    {
        Schema::dropIfExists('pointage_system_logs');
    }
};
