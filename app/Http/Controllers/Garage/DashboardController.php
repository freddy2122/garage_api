<?php

namespace App\Http\Controllers\Garage;

use App\Http\Controllers\Controller;
use App\Models\Demande;
use App\Models\Garage;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Afficher les statistiques du dashboard du garage
     */
    public function index(Request $request): JsonResponse
    {
        $garage = $request->user()->garage;
        
        // Statistiques des demandes
        $statsDemandes = [
            'total' => Demande::where('garage_id', $garage->id)->count(),
            'nouvelles' => Demande::where('garage_id', $garage->id)->where('statut', 'nouvelle')->count(),
            'en_cours' => Demande::where('garage_id', $garage->id)->where('statut', 'en-cours')->count(),
            'terminees' => Demande::where('garage_id', $garage->id)->where('statut', 'terminee')->count(),
        ];
        
        // Demandes récentes
        $demandesRecentes = Demande::where('garage_id', $garage->id)
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();
        
        // Statistiques mensuelles (6 derniers mois)
        $statsMensuelles = Demande::where('garage_id', $garage->id)
            ->where('created_at', '>=', now()->subMonths(6))
            ->selectRaw('DATE_FORMAT(created_at, "%Y-%m") as mois, COUNT(*) as nombre')
            ->groupBy('mois')
            ->orderBy('mois')
            ->get();
        
        // Services les plus demandés
        $servicesPopulaires = Demande::where('garage_id', $garage->id)
            ->selectRaw('service, COUNT(*) as count')
            ->groupBy('service')
            ->orderByDesc('count')
            ->limit(5)
            ->get();
        
        return response()->json([
            'stats_demandes' => $statsDemandes,
            'demandes_recentes' => $demandesRecentes,
            'stats_mensuelles' => $statsMensuelles,
            'services_populaires' => $servicesPopulaires,
            'garage' => $garage,
        ]);
    }
}
