<?php
// Routes/api.php - Version finale corrigée

use Illuminate\Support\Facades\Route;
use Modules\Pointage\Http\Controllers\AffectationBadgeController;
use Modules\Pointage\Http\Controllers\PointageController;

/*
|--------------------------------------------------------------------------
| API Routes pour le module Pointage
|--------------------------------------------------------------------------
*/

// Routes pour les badges
Route::group([
    'prefix' => 'badges',
    'middleware' => 'auth:api', 
], function () {
    Route::get('/all', 'BadgeController@all');
    Route::get('/etats', 'BadgeController@getEtats');
    Route::put('/{id}/changeActif', 'BadgeController@changeActif')->where('id', '[0-9]+');
    Route::get('/extract_badge', 'BadgeController@extract_badge');
    
    // Routes CRUD standard
    Route::get('/', 'BadgeController@index');
    Route::post('/add', 'BadgeController@store');
    Route::get('/{id}', 'BadgeController@show')->where('id', '[0-9]+');
    Route::put('/{id}', 'BadgeController@update')->where('id', '[0-9]+');
    Route::delete('/{id}', 'BadgeController@destroy')->where('id', '[0-9]+');
});

// Routes pour les affectations de badges
Route::group([
    'prefix' => 'affectation_badges',
    'middleware' => 'auth:api', 
], function () {
    Route::get('/all_badges/user/{id}', [AffectationBadgeController::class, 'getAllAffBadgesByUser']);
    Route::get('/all', 'AffectationBadgeController@all');
    Route::get('/active', 'AffectationBadgeController@active');
    Route::get('/history/{badgeId}', 'AffectationBadgeController@history')->where('badgeId', '[0-9]+');
    Route::get('/users/{portId}', 'AffectationBadgeController@allUsers')->where('portId', '[0-9]+');
    
    // Routes CRUD standard
    Route::get('/', 'AffectationBadgeController@index');
    Route::post('/add', 'AffectationBadgeController@store');
    Route::get('/{id}', 'AffectationBadgeController@show')->where('id', '[0-9]+');
    Route::put('/{id}', 'AffectationBadgeController@update')->where('id', '[0-9]+');
    Route::delete('/{id}', 'AffectationBadgeController@destroy')->where('id', '[0-9]+');
});

// Routes pour les ports de badges
Route::group([
    'prefix' => 'badge_ports',
    'middleware' => 'auth:api', 
], function () {
    Route::post('/desaffecter_badge_port', 'BadgePortController@desaffecterBadgePort');
    Route::post('/store_affect_badge_port', 'BadgePortController@storeAffectBadgeToPort');
    Route::get('/badges_not_aff_port/{id}', 'BadgePortController@badges_not_aff_port')->where('id', '[0-9]+');
    Route::get('/all', 'BadgePortController@all');
    
    Route::get('/badge/{badgeId}', 'BadgePortController@getPortsByBadge')->where('badgeId', '[0-9]+');

    // Routes CRUD standard
    Route::get('/', 'BadgePortController@index');
    Route::post('/', 'BadgePortController@store');
    Route::get('/{id}', 'BadgePortController@show')->where('id', '[0-9]+');
    Route::put('/{id}', 'BadgePortController@update')->where('id', '[0-9]+');
    Route::delete('/{id}', 'BadgePortController@destroy')->where('id', '[0-9]+');
});

// Routes pour les types de badges
Route::group([
    'prefix' => 'type_badges',
    'middleware' => 'auth:api', 
], function () {
    Route::get('/all', 'TypeBadgeController@all');
    
    // Routes CRUD standard
    Route::get('/', 'TypeBadgeController@index');
    Route::post('/', 'TypeBadgeController@store');
    Route::get('/{id}', 'TypeBadgeController@show')->where('id', '[0-9]+');
    Route::put('/{id}', 'TypeBadgeController@update')->where('id', '[0-9]+');
    Route::delete('/{id}', 'TypeBadgeController@destroy')->where('id', '[0-9]+');
});

// Routes pour les états de badges
Route::group([
    'prefix' => 'etat_badges',
    'middleware' => 'auth:api', 
], function () {
    Route::get('/all', 'EtatBadgeController@all');
    
    // Routes CRUD standard
    Route::get('/', 'EtatBadgeController@index');
    Route::post('/', 'EtatBadgeController@store');
    Route::get('/{id}', 'EtatBadgeController@show')->where('id', '[0-9]+');
    Route::put('/{id}', 'EtatBadgeController@update')->where('id', '[0-9]+');
    Route::delete('/{id}', 'EtatBadgeController@destroy')->where('id', '[0-9]+');
});

// Routes pour les pointages
Route::group([
    'prefix' => 'pointing',
    'middleware' => 'auth:api', 
], function () {
    Route::get('/getPointing/{date}', 'PointageController@getPointing');
    Route::get('/getAnomalyPointing/{date}', 'PointageController@getAnomalyPointing');
    Route::post('/showPointing', 'PointageController@showPointing');
    Route::post('/correction_pointage_pnomalie', 'PointageController@correction_pointage_pnomalie');
    Route::post('/saveID', 'PointageController@saveID');
    Route::get('/getID', 'PointageController@getID');
    Route::post('/saveLog', 'PointageController@saveLog');
    Route::get('/getLog', 'PointageController@getLog');
    Route::post('/storeOffline', 'PointageController@storeOffline');
});

// Routes pour les pointages suspects
Route::group([
    'prefix' => 'pointing_suspect',
    'middleware' => 'auth:api', 
], function () {
    Route::get('/', 'PointageBadgeSuspectController@index');
    Route::post('/', 'PointageBadgeSuspectController@store');
    Route::post('/storeOffline', 'PointageBadgeSuspectController@storeOffline');
});



// Routes principales pour les pointages (nouveau système)
Route::group([
    'prefix' => 'pointages',
    'middleware' => 'auth:api', 
], function () {
    
    // Routes CRUD principales
    Route::get('/', 'PointageController@index');
    Route::post('/add', 'PointageController@store');
    Route::get('/{id}', 'PointageController@show')->where('id', '[0-9]+');
    Route::put('/{id}', 'PointageController@update')->where('id', '[0-9]+');
    Route::delete('/{id}', 'PointageController@destroy')->where('id', '[0-9]+');

    // Routes spécifiques aux pointages
    Route::get('/date/{date}', 'PointageController@getPointing')
        ->where('date', '[0-9]{4}-[0-9]{2}-[0-9]{2}');
    
    Route::get('/anomalies/{date}', 'PointageController@getAnomalyPointing')
        ->where('date', '[0-9]{4}-[0-9]{2}-[0-9]{2}');

    Route::post('/test-date-filter', 'PointageController@testDateFilter');
    Route::post('/search', 'PointageController@showPointing');
    Route::post('/bulk-import', 'PointageController@storeOffline');
    
    // Correction d'anomalies
    Route::post('/correct-anomaly', 'PointageController@correction_pointage_pnomalie');
    
    // Statistiques et rapports
    Route::get('/statistics', 'PointageController@getStatistics');
    
    // ✅ NOUVELLES ROUTES IoT INTÉGRÉES
    Route::post('/saveID', 'PointageController@saveID');
    Route::get('/getID', 'PointageController@getID');
    Route::post('/saveLog', 'PointageController@saveLog');
    Route::get('/getLog', 'PointageController@getLog');

    // ✅ NOUVELLES ROUTES POUR TYPES DE SORTIE
    Route::get('/statistics/exit-types', [PointageController::class, 'getExitTypeStatistics']);
    Route::get('/filter/exit-type', [PointageController::class, 'getPointagesByExitType']);


        // ✅ ROUTES ANOMALIES MISES À JOUR
        Route::group(['prefix' => 'anomalies'], function () {
            // Récupérer les anomalies
            Route::get('/', 'PointageController@getAnomalies');
            
            // ✅ ROUTE MISE À JOUR: Correction avec support ADD_AS_ANOMALY
            Route::post('/{anomaly_id}/correct', 'PointageController@correctAnomaly')
                ->where('anomaly_id', '[0-9]+');
            
            // Statistiques et exports
            Route::get('/statistics', 'PointageController@getAnomalyStatistics');
            Route::get('/dashboard', 'PointageController@getAnomalyDashboard');
            Route::get('/by-type', 'PointageController@getAnomaliesByType');
            Route::get('/export', 'PointageController@exportAnomalies');

            // ✅ NOUVELLES ROUTES POUR ANOMALIES DE BOUTON
        Route::get('/button-exits', [PointageController::class, 'getButtonExitAnomalies']);
        Route::get('/by-exit-type', [PointageController::class, 'getAnomaliesByExitType']);

        });

        // ✅ NOUVELLES ROUTES POUR LES TENTATIVES D'ACCÈS
    Route::group(['prefix' => 'access-attempts'], function () {
        // Récupérer les tentatives d'accès avec filtres
        Route::get('/', [PointageController::class, 'getAccessAttempts']);
        
        // Statistiques des tentatives d'accès
        Route::get('/statistics', [PointageController::class, 'getAccessAttemptsStatistics']);
        
        // Dashboard des tentatives d'accès
        Route::get('/dashboard', [PointageController::class, 'getAccessAttemptsDashboard']);
        
        // Export des tentatives d'accès
        Route::get('/export', [PointageController::class, 'exportAccessAttempts']);
        
        // Tentatives par type
        Route::get('/by-type/{type}', [PointageController::class, 'getAccessAttemptsByType'])
            ->where('type', 'UNAUTHORIZED_PORT|BADGE_NOT_FOUND|BADGE_INACTIVE');
        
        // Tentatives par port
        Route::get('/by-port/{port_id}', [PointageController::class, 'getAccessAttemptsByPort'])
            ->where('port_id', '[0-9]+');
        
        // Tentatives récentes (dernières 24h)
        Route::get('/recent', [PointageController::class, 'getRecentAccessAttempts']);
        
        // Tentatives critiques (haute sévérité)
        Route::get('/critical', [PointageController::class, 'getCriticalAccessAttempts']);
    });
});

// Route pour les statistiques d'anomalies
Route::group([
    'prefix' => 'pointage-anomalies',
    'middleware' => 'auth:api', 
], function () {
    Route::get('/dashboard', 'PointageController@getAnomalyDashboard');
    Route::get('/by-type', 'PointageController@getAnomaliesByType');
    Route::get('/by-severity', 'PointageController@getAnomaliesBySeverity');
});



Route::get('/pointages', [PointageController::class, 'index']);




