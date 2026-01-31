<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Garage;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class UtilisateurController extends Controller
{
    /**
     * Afficher la liste des utilisateurs
     */
    public function index(Request $request): JsonResponse
    {
        $query = User::query();
        
        // Filtrage par rôle
        if ($request->has('role') && $request->role !== 'tous') {
            $query->where('role', $request->role);
        }
        
        // Filtrage par statut
        if ($request->has('statut') && $request->statut !== 'tous') {
            $query->where('actif', $request->statut === 'actif');
        }
        
        // Recherche
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('telephone', 'like', "%{$search}%");
            });
        }
        
        $utilisateurs = $query->orderBy('created_at', 'desc')->paginate(20);
        
        return response()->json([
            'utilisateurs' => $utilisateurs->items(),
            'pagination' => [
                'current_page' => $utilisateurs->currentPage(),
                'last_page' => $utilisateurs->lastPage(),
                'per_page' => $utilisateurs->perPage(),
                'total' => $utilisateurs->total(),
            ]
        ]);
    }
    
    /**
     * Afficher un utilisateur spécifique
     */
    public function show(User $utilisateur): JsonResponse
    {
        // Charger les informations supplémentaires selon le rôle
        if ($utilisateur->role === 'garage') {
            $utilisateur->load('garage');
        }
        
        return response()->json([
            'utilisateur' => $utilisateur
        ]);
    }
    
    /**
     * Activer/Désactiver un utilisateur
     */
    public function toggleStatus(User $utilisateur): JsonResponse
    {
        $utilisateur->update([
            'actif' => !$utilisateur->actif
        ]);
        
        $message = $utilisateur->actif ? 'Utilisateur activé avec succès' : 'Utilisateur désactivé avec succès';
        
        return response()->json([
            'message' => $message,
            'utilisateur' => $utilisateur->fresh()
        ]);
    }
}
