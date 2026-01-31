<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class ParametreController extends Controller
{
    /**
     * Afficher les paramètres de la plateforme
     */
    public function index(): JsonResponse
    {
        $parametres = [
            'general' => [
                'nom_plateforme' => Cache::get('parametres.nom_plateforme', 'JOYCE'),
                'email_support' => Cache::get('parametres.email_support', 'support@joyce.local'),
                'timeout_session' => Cache::get('parametres.timeout_session', 60),
                'mode_maintenance' => Cache::get('parametres.mode_maintenance', false),
            ],
            'securite' => [
                'cles_tokens' => [
                    'mapbox_public_key' => Cache::get('parametres.mapbox_public_key', ''),
                    'stripe_public_key' => Cache::get('parametres.stripe_public_key', ''),
                ]
            ],
            'journalisation' => [
                'activer_logs' => Cache::get('parametres.activer_logs', true),
                'activer_exports' => Cache::get('parametres.activer_exports', false),
                'niveau_logs' => Cache::get('parametres.niveau_logs', 'info'),
            ]
        ];
        
        return response()->json([
            'parametres' => $parametres
        ]);
    }
    
    /**
     * Mettre à jour les paramètres
     */
    public function update(Request $request): JsonResponse
    {
        $request->validate([
            'general.nom_plateforme' => 'required|string|max:255',
            'general.email_support' => 'required|email',
            'general.timeout_session' => 'required|integer|min:5|max:1440',
            'general.mode_maintenance' => 'boolean',
            'securite.cles_tokens.mapbox_public_key' => 'nullable|string',
            'securite.cles_tokens.stripe_public_key' => 'nullable|string',
            'journalisation.activer_logs' => 'boolean',
            'journalisation.activer_exports' => 'boolean',
            'journalisation.niveau_logs' => 'required|in:debug,info,warning,error',
        ]);
        
        // Mise à jour des paramètres généraux
        Cache::forever('parametres.nom_plateforme', $request->input('general.nom_plateforme'));
        Cache::forever('parametres.email_support', $request->input('general.email_support'));
        Cache::forever('parametres.timeout_session', $request->input('general.timeout_session'));
        Cache::forever('parametres.mode_maintenance', $request->input('general.mode_maintenance'));
        
        // Mise à jour des paramètres de sécurité
        Cache::forever('parametres.mapbox_public_key', $request->input('securite.cles_tokens.mapbox_public_key'));
        Cache::forever('parametres.stripe_public_key', $request->input('securite.cles_tokens.stripe_public_key'));
        
        // Mise à jour des paramètres de journalisation
        Cache::forever('parametres.activer_logs', $request->input('journalisation.activer_logs'));
        Cache::forever('parametres.activer_exports', $request->input('journalisation.activer_exports'));
        Cache::forever('parametres.niveau_logs', $request->input('journalisation.niveau_logs'));
        
        return response()->json([
            'message' => 'Paramètres mis à jour avec succès',
            'parametres' => $this->index()->getData()['parametres']
        ]);
    }
}
