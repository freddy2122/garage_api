<?php

namespace App\Http\Controllers\Garage;

use App\Http\Controllers\Controller;
use App\Models\Demande;
use App\Models\Garage;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class StatistiqueController extends Controller
{
    /**
     * Afficher les statistiques détaillées du garage
     */
    public function index(Request $request): JsonResponse
    {
        $garage = $request->user()->garage;
        
        // Période par défaut : 30 derniers jours
        $periode = $request->get('periode', '30jours');
        
        $dateDebut = match($periode) {
            '7jours' => now()->subDays(7),
            '30jours' => now()->subDays(30),
            '3mois' => now()->subMonths(3),
            '6mois' => now()->subMonths(6),
            '1an' => now()->subYear(),
            default => now()->subDays(30)
        };
        
        // Statistiques des demandes
        $statsDemandes = [
            'total' => Demande::where('garage_id', $garage->id)->where('created_at', '>=', $dateDebut)->count(),
            'par_statut' => Demande::where('garage_id', $garage->id)->where('created_at', '>=', $dateDebut)
                ->selectRaw('statut, COUNT(*) as count')
                ->groupBy('statut')
                ->pluck('count', 'statut')
                ->toArray(),
            'par_mois' => Demande::where('garage_id', $garage->id)->where('created_at', '>=', $dateDebut)
                ->selectRaw('DATE_FORMAT(created_at, "%Y-%m") as mois, COUNT(*) as count')
                ->groupBy('mois')
                ->orderBy('mois')
                ->get()
        ];
        
        // Services les plus demandés
        $servicesPopulaires = Demande::where('garage_id', $garage->id)->where('created_at', '>=', $dateDebut)
            ->selectRaw('service, COUNT(*) as count')
            ->groupBy('service')
            ->orderByDesc('count')
            ->limit(10)
            ->get();
        
        // Répartition géographique des demandes
        $repartitionGeo = Demande::where('garage_id', $garage->id)->where('created_at', '>=', $dateDebut)
            ->selectRaw('pays, ville, COUNT(*) as count')
            ->groupBy(['pays', 'ville'])
            ->orderByDesc('count')
            ->limit(10)
            ->get();
        
        // Évolution des revenus (simulés)
        $evolutionRevenus = Demande::where('garage_id', $garage->id)->where('created_at', '>=', $dateDebut)
            ->selectRaw('DATE_FORMAT(created_at, "%Y-%m") as mois, COUNT(*) * 5000 as revenu_estime')
            ->groupBy('mois')
            ->orderBy('mois')
            ->get();
        
        return response()->json([
            'periode' => $periode,
            'date_debut' => $dateDebut->format('Y-m-d'),
            'demandes' => $statsDemandes,
            'services_populaires' => $servicesPopulaires,
            'repartition_geographique' => $repartitionGeo,
            'evolution_revenus' => $evolutionRevenus,
            'garage' => $garage,
        ]);
    }
}
