<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::get('/garages', [\App\Http\Controllers\PublicApi\GarageController::class, 'index']);
Route::get('/garages/{garage}', [\App\Http\Controllers\PublicApi\GarageController::class, 'show']);
Route::get('/garages/{garage}/audio', [\App\Http\Controllers\PublicApi\GarageController::class, 'audio']);

// Témoignages publics
Route::get('/temoignages', [\App\Http\Controllers\PublicApi\TemoignageController::class, 'index']);
Route::post('/temoignages', [\App\Http\Controllers\PublicApi\TemoignageController::class, 'store']);

// Webhook de paiement (public, sans authentification)
Route::post('/payment/webhook', [\App\Http\Controllers\PublicApi\PaymentWebhookController::class, 'handle']);

Route::prefix('garage')->group(function () {
    Route::post('/register', [\App\Http\Controllers\Auth\GarageAuthController::class, 'register']);
    Route::post('/login', [\App\Http\Controllers\Auth\GarageAuthController::class, 'login']);

    Route::middleware(['auth:sanctum', 'role:garage', 'garage.approved'])->group(function () {
        Route::get('/me', [\App\Http\Controllers\Garage\GarageMeController::class, 'me']);
        Route::put('/profile', [\App\Http\Controllers\Garage\GarageMeController::class, 'updateProfile']);
        Route::put('/location', [\App\Http\Controllers\Garage\GarageMeController::class, 'updateLocation']);
        Route::post('/photo', [\App\Http\Controllers\Garage\GarageMeController::class, 'uploadPhoto']);
        Route::post('/logout', [\App\Http\Controllers\Auth\GarageAuthController::class, 'logout']);
        
        // Demandes du garage
        Route::get('/demandes', [\App\Http\Controllers\Garage\DemandeController::class, 'index']);
        Route::get('/demandes/{demande}', [\App\Http\Controllers\Garage\DemandeController::class, 'show']);
        Route::put('/demandes/{demande}/status', [\App\Http\Controllers\Garage\DemandeController::class, 'updateStatus']);
        
        // Dashboard du garage
        Route::get('/dashboard', [\App\Http\Controllers\Garage\DashboardController::class, 'index']);
        
        // Statistiques du garage
        Route::get('/statistiques', [\App\Http\Controllers\Garage\StatistiqueController::class, 'index']);
        
        // Abonnements
        Route::get('/subscription/plans', [\App\Http\Controllers\Garage\SubscriptionController::class, 'plans']);
        Route::get('/subscription/status', [\App\Http\Controllers\Garage\SubscriptionController::class, 'status']);
        Route::post('/subscription/payment', [\App\Http\Controllers\Garage\SubscriptionController::class, 'initiatePayment']);
    });
});

Route::prefix('admin')->group(function () {
    Route::post('/login', [\App\Http\Controllers\Auth\AdminAuthController::class, 'login']);

    Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
        Route::get('/me', [\App\Http\Controllers\Auth\AdminAuthController::class, 'me']);
        Route::post('/logout', [\App\Http\Controllers\Auth\AdminAuthController::class, 'logout']);

        // Garages
        Route::get('/garages', [\App\Http\Controllers\Admin\GarageValidationController::class, 'index']);
        Route::post('/garages/{garage}/approve', [\App\Http\Controllers\Admin\GarageValidationController::class, 'approve']);
        Route::post('/garages/{garage}/reject', [\App\Http\Controllers\Admin\GarageValidationController::class, 'reject']);
        
        // Demandes
        Route::get('/demandes', [\App\Http\Controllers\Admin\DemandeController::class, 'index']);
        Route::get('/demandes/{demande}', [\App\Http\Controllers\Admin\DemandeController::class, 'show']);
        Route::put('/demandes/{demande}/status', [\App\Http\Controllers\Admin\DemandeController::class, 'updateStatus']);
        
        // Dashboard
        Route::get('/dashboard', [\App\Http\Controllers\Admin\DashboardController::class, 'index']);
        
        // Utilisateurs
        Route::get('/utilisateurs', [\App\Http\Controllers\Admin\UtilisateurController::class, 'index']);
        Route::get('/utilisateurs/{utilisateur}', [\App\Http\Controllers\Admin\UtilisateurController::class, 'show']);
        Route::post('/utilisateurs/{utilisateur}/toggle-status', [\App\Http\Controllers\Admin\UtilisateurController::class, 'toggleStatus']);
        
        // Statistiques
        Route::get('/statistiques', [\App\Http\Controllers\Admin\StatistiqueController::class, 'index']);
        
        // Paramètres
        Route::get('/parametres', [\App\Http\Controllers\Admin\ParametreController::class, 'index']);
        Route::put('/parametres', [\App\Http\Controllers\Admin\ParametreController::class, 'update']);
        
        // Témoignages
        Route::get('/temoignages', [\App\Http\Controllers\Admin\TemoignageController::class, 'index']);
        Route::get('/temoignages/{temoignage}', [\App\Http\Controllers\Admin\TemoignageController::class, 'show']);
        Route::post('/temoignages/{temoignage}/approve', [\App\Http\Controllers\Admin\TemoignageController::class, 'approve']);
        Route::post('/temoignages/{temoignage}/reject', [\App\Http\Controllers\Admin\TemoignageController::class, 'reject']);
        Route::delete('/temoignages/{temoignage}', [\App\Http\Controllers\Admin\TemoignageController::class, 'delete']);
    });
});
