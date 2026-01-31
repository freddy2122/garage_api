<?php

namespace App\Http\Controllers\Garage;

use App\Http\Controllers\Controller;
use App\Models\Demande;
use App\Models\Garage;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class DemandeController extends Controller
{
    /**
     * Afficher les demandes du garage connecté
     */
    public function index(Request $request): JsonResponse
    {
        $garage = $request->user()->garage;
        
        $query = Demande::where('garage_id', $garage->id);
        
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
                  ->orWhere('adresse', 'like', "%{$search}%");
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
    public function show(Request $request, Demande $demande): JsonResponse
    {
        $garage = $request->user()->garage;
        
        // Vérifier que la demande appartient bien au garage
        if ($demande->garage_id !== $garage->id) {
            return response()->json(['message' => 'Non autorisé'], 403);
        }
        
        return response()->json([
            'demande' => $demande
        ]);
    }
    
    /**
     * Mettre à jour le statut d'une demande
     */
    public function updateStatus(Request $request, Demande $demande): JsonResponse
    {
        $garage = $request->user()->garage;
        
        // Vérifier que la demande appartient bien au garage
        if ($demande->garage_id !== $garage->id) {
            return response()->json(['message' => 'Non autorisé'], 403);
        }
        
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
