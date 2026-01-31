<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Demande;
use App\Models\Garage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class StatistiqueController extends Controller
{
    /**
     * Afficher les statistiques détaillées
     */
    public function index(Request $request): JsonResponse
    {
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
            'total' => Demande::where('created_at', '>=', $dateDebut)->count(),
            'par_statut' => Demande::where('created_at', '>=', $dateDebut)
                ->selectRaw('statut, COUNT(*) as count')
                ->groupBy('statut')
                ->pluck('count', 'statut')
                ->toArray(),
            'par_mois' => Demande::where('created_at', '>=', $dateDebut)
                ->selectRaw('DATE_FORMAT(created_at, "%Y-%m") as mois, COUNT(*) as count')
                ->groupBy('mois')
                ->orderBy('mois')
                ->get()
        ];
        
        // Statistiques des garages
        $statsGarages = [
            'total' => Garage::count(),
            'actifs' => Garage::where('status', 'approved')->count(),
            'approuves' => Garage::where('status', 'approved')->count(),
            'en_attente' => Garage::where('status', 'pending')->count(),
            'rejetes' => Garage::where('status', 'rejected')->count(),
            'par_ville' => Garage::selectRaw('ville, COUNT(*) as count')
                ->groupBy('ville')
                ->orderByDesc('count')
                ->limit(10)
                ->get()
        ];
        
        // Statistiques des utilisateurs
        $statsUtilisateurs = [
            'total' => User::count(),
            'par_role' => User::selectRaw('role, COUNT(*) as count')
                ->groupBy('role')
                ->pluck('count', 'role')
                ->toArray(),
            'actifs' => User::where('actif', true)->count(),
            'inscriptions_par_mois' => User::where('created_at', '>=', $dateDebut)
                ->selectRaw('DATE_FORMAT(created_at, "%Y-%m") as mois, COUNT(*) as count')
                ->groupBy('mois')
                ->orderBy('mois')
                ->get()
        ];
        
        // Services les plus demandés
        $servicesPopulaires = Demande::where('created_at', '>=', $dateDebut)
            ->selectRaw('service, COUNT(*) as count')
            ->groupBy('service')
            ->orderByDesc('count')
            ->limit(10)
            ->get();
        
        // Répartition géographique des demandes
        $repartitionGeo = Demande::where('created_at', '>=', $dateDebut)
            ->selectRaw('pays, ville, COUNT(*) as count')
            ->groupBy(['pays', 'ville'])
            ->orderByDesc('count')
            ->limit(15)
            ->get();
        
        return response()->json([
            'periode' => $periode,
            'date_debut' => $dateDebut->format('Y-m-d'),
            'demandes' => $statsDemandes,
            'garages' => $statsGarages,
            'utilisateurs' => $statsUtilisateurs,
            'services_populaires' => $servicesPopulaires,
            'repartition_geographique' => $repartitionGeo,
        ]);
    }
}
