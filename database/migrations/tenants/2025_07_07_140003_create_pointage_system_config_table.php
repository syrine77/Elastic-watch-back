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
        if (!Schema::hasTable('pointage_system_config')) {
            Schema::create('pointage_system_config', function (Blueprint $table) {
                $table->id();
                
                // Clé de configuration
                $table->string('config_key', 100)->unique()->comment('Clé de configuration');
                $table->string('config_type', 50)->default('string')->comment('Type de la valeur (string, json, boolean, integer)');
                
                // Valeur de configuration
                $table->text('config_value')->nullable()->comment('Valeur de configuration');
                
                // Métadonnées
                $table->string('description', 500)->nullable()->comment('Description de la configuration');
                $table->string('category', 100)->default('general')->comment('Catégorie de configuration');
                $table->boolean('is_public')->default(false)->comment('Visible publiquement (sans auth)');
                $table->boolean('is_editable')->default(true)->comment('Modifiable via interface');
                
                // Audit
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
                
                // Index
                $table->index(['config_key'], 'idx_config_key');
                $table->index(['category'], 'idx_config_category');
                $table->index(['is_public'], 'idx_config_public');
                
                // Clés étrangères pour audit
                $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
                $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');
            });
            
            // Insérer des configurations par défaut (étendues pour boutons)
            DB::table('pointage_system_config')->insert([
                [
                    'config_key' => 'pointage.timezone',
                    'config_type' => 'string',
                    'config_value' => 'Africa/Tunis',
                    'description' => 'Fuseau horaire pour les pointages',
                    'category' => 'system',
                    'is_public' => true,
                    'created_at' => now(),
                    'updated_at' => now()
                ],
                [
                    'config_key' => 'pointage.auto_detect_user',
                    'config_type' => 'boolean',
                    'config_value' => 'true',
                    'description' => 'Détection automatique de l\'utilisateur par l\'affectation du badge',
                    'category' => 'behavior',
                    'is_public' => false,
                    'created_at' => now(),
                    'updated_at' => now()
                ],
                [
                    'config_key' => 'pointage.allow_duplicate_daily',
                    'config_type' => 'boolean',
                    'config_value' => 'false',
                    'description' => 'Autoriser plusieurs pointages du même sens par jour',
                    'category' => 'validation',
                    'is_public' => false,
                    'created_at' => now(),
                    'updated_at' => now()
                ],
                [
                    'config_key' => 'pointage.max_retroactive_days',
                    'config_type' => 'integer',
                    'config_value' => '30',
                    'description' => 'Nombre maximum de jours pour un pointage rétroactif',
                    'category' => 'validation',
                    'is_public' => false,
                    'created_at' => now(),
                    'updated_at' => now()
                ],
                [
                    'config_key' => 'pointage.anomaly_detection_rules',
                    'config_type' => 'json',
                    'config_value' => '{"max_daily_pointages": 10, "min_interval_minutes": 5, "check_weekend_access": true}',
                    'description' => 'Règles de détection des anomalies',
                    'category' => 'anomaly',
                    'is_public' => false,
                    'created_at' => now(),
                    'updated_at' => now()
                ],
                [
                    'config_key' => 'pointage.device_heartbeat_interval',
                    'config_type' => 'integer',
                    'config_value' => '60',
                    'description' => 'Intervalle de heartbeat des devices en secondes',
                    'category' => 'device',
                    'is_public' => true,
                    'created_at' => now(),
                    'updated_at' => now()
                ],
                [
                    'config_key' => 'pointage.backup_retention_days',
                    'config_type' => 'integer',
                    'config_value' => '365',
                    'description' => 'Durée de rétention des sauvegardes en jours',
                    'category' => 'maintenance',
                    'is_public' => false,
                    'created_at' => now(),
                    'updated_at' => now()
                ],
                // ✅ NOUVEAU: Configurations spécifiques aux boutons
                [
                    'config_key' => 'pointage.button_exit_enabled',
                    'config_type' => 'boolean',
                    'config_value' => 'true',
                    'description' => 'Activer les sorties par bouton EXIT',
                    'category' => 'button',
                    'is_public' => false,
                    'created_at' => now(),
                    'updated_at' => now()
                ],
                [
                    'config_key' => 'pointage.button_exit_anomaly_rules',
                    'config_type' => 'json',
                    'config_value' => '{"max_exits_per_5min": 3, "detect_rush_hour": true, "unusual_hour_threshold": 22}',
                    'description' => 'Règles de détection d\'anomalies pour boutons',
                    'category' => 'button',
                    'is_public' => false,
                    'created_at' => now(),
                    'updated_at' => now()
                ]
            ]);
            
            DB::statement("ALTER TABLE pointage_system_config COMMENT 'Configuration du système de pointage'");
            echo "✅ Table pointage_system_config créée avec succès\n";
        } else {
            echo "ℹ️ Table pointage_system_config existe déjà\n";
            $this->addMissingConfigurations();
        }
    }
    
    private function addMissingConfigurations()
    {
        // Ajouter les nouvelles configurations pour les boutons si elles n'existent pas
        $buttonConfigs = [
            [
                'config_key' => 'pointage.button_exit_enabled',
                'config_type' => 'boolean',
                'config_value' => 'true',
                'description' => 'Activer les sorties par bouton EXIT',
                'category' => 'button',
                'is_public' => false
            ],
            [
                'config_key' => 'pointage.button_exit_anomaly_rules',
                'config_type' => 'json',
                'config_value' => '{"max_exits_per_5min": 3, "detect_rush_hour": true, "unusual_hour_threshold": 22}',
                'description' => 'Règles de détection d\'anomalies pour boutons',
                'category' => 'button',
                'is_public' => false
            ]
        ];
        
        foreach ($buttonConfigs as $config) {
            $exists = DB::table('pointage_system_config')
                ->where('config_key', $config['config_key'])
                ->exists();
            
            if (!$exists) {
                DB::table('pointage_system_config')->insert(array_merge($config, [
                    'created_at' => now(),
                    'updated_at' => now()
                ]));
                echo "✅ Configuration '{$config['config_key']}' ajoutée\n";
            }
        }
    }

    public function down()
    {
        Schema::dropIfExists('pointage_system_config');
    }
};