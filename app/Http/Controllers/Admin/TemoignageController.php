<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Temoignage;
use Illuminate\Http\Request;

class TemoignageController extends Controller
{
    public function index(Request $request)
    {
        $query = Temoignage::query()->with('garage:id,raison_sociale');

        // Filtre par statut
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $temoignages = $query->orderByDesc('created_at')->paginate(20);

        return response()->json($temoignages);
    }

    public function show(Temoignage $temoignage)
    {
        $temoignage->load('garage:id,raison_sociale');
        return response()->json($temoignage);
    }

    public function approve(Temoignage $temoignage)
    {
        if ($temoignage->status === 'approved') {
            return response()->json(['message' => 'Ce témoignage est déjà approuvé.'], 400);
        }

        $temoignage->update([
            'status' => 'approved',
            'validated_at' => now(),
            'rejection_reason' => null,
        ]);

        return response()->json([
            'message' => 'Témoignage approuvé avec succès.',
            'temoignage' => $temoignage->load('garage:id,raison_sociale'),
        ]);
    }

    public function reject(Request $request, Temoignage $temoignage)
    {
        $validated = $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        if ($temoignage->status === 'rejected') {
            return response()->json(['message' => 'Ce témoignage est déjà rejeté.'], 400);
        }

        $temoignage->update([
            'status' => 'rejected',
            'rejection_reason' => $validated['rejection_reason'] ?? null,
        ]);

        return response()->json([
            'message' => 'Témoignage rejeté.',
            'temoignage' => $temoignage->load('garage:id,raison_sociale'),
        ]);
    }

    public function delete(Temoignage $temoignage)
    {
        $temoignage->delete();

        return response()->json(['message' => 'Témoignage supprimé avec succès.']);
    }
}
