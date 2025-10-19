<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // ✅ CORRECTION: Vérifier si les tables existent déjà
        if (!Schema::hasTable('pointage_daily_statistics')) {
            Schema::create('pointage_daily_statistics', function (Blueprint $table) {
                $table->id();
                
                // Clé de regroupement
                $table->date('stat_date')->comment('Date des statistiques');
                $table->enum('stat_type', ['GLOBAL', 'USER', 'BADGE', 'PORT', 'DEVICE'])
                      ->comment('Type de statistique');
                $table->string('entity_id', 100)->nullable()->comment('ID de l\'entité concernée (user_id, badge_id, etc.)');
                
                // Compteurs principaux
                $table->integer('total_pointages')->default(0)->comment('Nombre total de pointages');
                $table->integer('total_entrees')->default(0)->comment('Nombre d\'entrées');
                $table->integer('total_sorties')->default(0)->comment('Nombre de sorties');
                $table->integer('total_anomalies')->default(0)->comment('Nombre d\'anomalies');
                
                // ✅ NOUVEAU: Compteurs spécifiques aux boutons
                $table->integer('total_button_exits')->default(0)->comment('Nombre de sorties par bouton');
                $table->integer('total_rfid_exits')->default(0)->comment('Nombre de sorties par carte RFID');
                $table->integer('button_anomalies')->default(0)->comment('Anomalies liées aux boutons');
                
                // Métadonnées de qualité
                $table->integer('pointages_edites')->default(0)->comment('Pointages modifiés');
                $table->integer('pointages_sans_user')->default(0)->comment('Pointages sans utilisateur');
                $table->decimal('taux_qualite', 5, 2)->default(100.00)->comment('Pourcentage de qualité des données');
                
                // Timing
                $table->time('premiere_entree')->nullable()->comment('Heure de première entrée');
                $table->time('derniere_sortie')->nullable()->comment('Heure de dernière sortie');
                $table->integer('duree_presence_minutes')->nullable()->comment('Durée de présence en minutes');
                
                // Métadonnées du calcul
                $table->timestamp('calculated_at')->comment('Timestamp du calcul');
                $table->string('calculation_version', 20)->default('1.0')->comment('Version de l\'algorithme de calcul');
                $table->json('additional_metrics')->nullable()->comment('Métriques supplémentaires (JSON)');
                
                $table->timestamps();
                
                // Index uniques et de performance
                $table->unique(['stat_date', 'stat_type', 'entity_id'], 'unique_daily_stat');
                $table->index(['stat_date'], 'idx_stats_date');
                $table->index(['stat_type'], 'idx_stats_type');
                $table->index(['entity_id'], 'idx_stats_entity');
                $table->index(['calculated_at'], 'idx_stats_calculated');
                $table->index(['stat_date', 'stat_type'], 'idx_stats_date_type');
            });
        }
        
        if (!Schema::hasTable('pointage_monthly_statistics')) {
            Schema::create('pointage_monthly_statistics', function (Blueprint $table) {
                $table->id();
                
                $table->year('stat_year')->comment('Année des statistiques');
                $table->tinyInteger('stat_month')->comment('Mois des statistiques (1-12)');
                $table->enum('stat_type', ['GLOBAL', 'USER', 'BADGE', 'PORT', 'DEVICE']);
                $table->string('entity_id', 100)->nullable();
                
                // Agrégats mensuels
                $table->integer('total_pointages')->default(0);
                $table->integer('total_entrees')->default(0);
                $table->integer('total_sorties')->default(0);
                $table->integer('total_anomalies')->default(0);
                $table->integer('jours_actifs')->default(0)->comment('Nombre de jours avec activité');
                
                // ✅ NOUVEAU: Statistiques boutons
                $table->integer('total_button_exits')->default(0)->comment('Total sorties par bouton');
                $table->integer('total_rfid_exits')->default(0)->comment('Total sorties par RFID');
                $table->decimal('button_usage_ratio', 5, 2)->default(0)->comment('Ratio d\'utilisation boutons (%)');
                
                // Moyennes
                $table->decimal('moyenne_pointages_jour', 8, 2)->default(0)->comment('Moyenne pointages/jour');
                $table->decimal('moyenne_duree_presence', 8, 2)->default(0)->comment('Moyenne durée présence (heures)');
                
                // Métadonnées
                $table->timestamp('calculated_at');
                $table->timestamps();
                
                // Index
                $table->unique(['stat_year', 'stat_month', 'stat_type', 'entity_id'], 'unique_monthly_stat');
                $table->index(['stat_year', 'stat_month'], 'idx_monthly_stats_period');
                $table->index(['stat_type'], 'idx_monthly_stats_type');
                $table->index(['entity_id'], 'idx_monthly_stats_entity');
            });
        }
        
        // Vue mise à jour pour inclure les statistiques boutons
        try {
            DB::statement("DROP VIEW IF EXISTS pointage_stats_summary");
            DB::statement("
                CREATE VIEW pointage_stats_summary AS
                SELECT 
                    stat_date,
                    SUM(total_pointages) as total_pointages,
                    SUM(total_entrees) as total_entrees,
                    SUM(total_sorties) as total_sorties,
                    SUM(total_anomalies) as total_anomalies,
                    SUM(total_button_exits) as total_button_exits,
                    SUM(total_rfid_exits) as total_rfid_exits,
                    AVG(taux_qualite) as taux_qualite_moyen,
                    COUNT(DISTINCT entity_id) as entites_actives,
                    CASE 
                        WHEN SUM(total_sorties) > 0 
                        THEN ROUND((SUM(total_button_exits) / SUM(total_sorties)) * 100, 2) 
                        ELSE 0 
                    END as pourcentage_sorties_bouton
                FROM pointage_daily_statistics 
                WHERE stat_type = 'GLOBAL'
                GROUP BY stat_date
                ORDER BY stat_date DESC
            ");
        } catch (\Exception $e) {
            echo "⚠️ Erreur création vue: " . $e->getMessage() . "\n";
        }
        
        DB::statement("ALTER TABLE pointage_daily_statistics COMMENT 'Statistiques quotidiennes pré-calculées du pointage'");
        DB::statement("ALTER TABLE pointage_monthly_statistics COMMENT 'Statistiques mensuelles agrégées du pointage'");
        
        echo "✅ Tables de statistiques créées avec succès\n";
    }

    public function down()
    {
        DB::statement("DROP VIEW IF EXISTS pointage_stats_summary");
        Schema::dropIfExists('pointage_monthly_statistics');
        Schema::dropIfExists('pointage_daily_statistics');
    }
};