<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Garage;
use App\Models\Demande;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Afficher les statistiques du dashboard
     */
    public function index(): JsonResponse
    {
        // Statistiques générales
        $stats = [
            'total_garages' => Garage::count(),
            'garages_actifs' => Garage::where('status', 'approved')->count(),
            'garages_en_attente' => Garage::where('status', 'pending')->count(),
            'garages_rejetes' => Garage::where('status', 'rejected')->count(),
            'total_demandes' => Demande::count(),
            'demandes_nouvelles' => Demande::where('statut', 'nouvelle')->count(),
            'demandes_en_cours' => Demande::where('statut', 'en-cours')->count(),
            'demandes_terminees' => Demande::where('statut', 'terminee')->count(),
            'total_utilisateurs' => User::count(),
            'utilisateurs_actifs' => User::where('actif', true)->count(),
        ];
        
        // Demandes récentes
        $demandesRecentes = Demande::with(['garage'])
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();
        
        // Garages récents
        $garagesRecents = Garage::orderBy('created_at', 'desc')
            ->take(5)
            ->get();
        
        // Statistiques par mois (6 derniers mois)
        $statsMensuelles = DB::table('demandes')
            ->selectRaw('DATE_FORMAT(created_at, "%Y-%m") as mois, COUNT(*) as nombre')
            ->where('created_at', '>=', now()->subMonths(6))
            ->groupBy('mois')
            ->orderBy('mois')
            ->get();
        
        return response()->json([
            'stats' => $stats,
            'demandes_recentes' => $demandesRecentes,
            'garages_recents' => $garagesRecents,
            'stats_mensuelles' => $statsMensuelles,
        ]);
    }
}
