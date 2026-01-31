<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Demande;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class DemandeController extends Controller
{
    /**
     * Afficher la liste des demandes
     */
    public function index(Request $request): JsonResponse
    {
        $query = Demande::with(['garage', 'client']);
        
        // Filtrage par statut
        if ($request->has('statut') && $request->statut !== 'toutes') {
            $query->where('statut', $request->statut);
        }
        
        // Recherche
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('nom_client', 'like', "%{$search}%")
                  ->orWhere('service', 'like', "%{$search}%")
                  ->orWhere('ville', 'like', "%{$search}%")
                  ->orWhereHas('garage', function($subQuery) use ($search) {
                      $subQuery->where('nom', 'like', "%{$search}%");
                  });
            });
        }
        
        $demandes = $query->orderBy('created_at', 'desc')->paginate(20);
        
        return response()->json([
            'demandes' => $demandes->items(),
            'pagination' => [
                'current_page' => $demandes->currentPage(),
                'last_page' => $demandes->lastPage(),
                'per_page' => $demandes->perPage(),
                'total' => $demandes->total(),
            ]
        ]);
    }
    
    /**
     * Afficher une demande spécifique
     */
    public function show(Demande $demande): JsonResponse
    {
        $demande->load(['garage', 'client']);
        
        return response()->json([
            'demande' => $demande
        ]);
    }
    
    /**
     * Mettre à jour le statut d'une demande
     */
    public function updateStatus(Request $request, Demande $demande): JsonResponse
    {
        $request->validate([
            'statut' => 'required|in:nouvelle,en-cours,terminee,annulee'
        ]);
        
        $demande->update([
            'statut' => $request->statut
        ]);
        
        return response()->json([
            'message' => 'Statut de la demande mis à jour avec succès',
            'demande' => $demande->fresh()
        ]);
    }
}
