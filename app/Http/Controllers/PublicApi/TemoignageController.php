<?php

namespace App\Http\Controllers\PublicApi;

use App\Http\Controllers\Controller;
use App\Models\Temoignage;
use Illuminate\Http\Request;

class TemoignageController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->query('per_page', 10);
        $perPage = min(max((int) $perPage, 1), 50); // Entre 1 et 50

        $temoignages = Temoignage::query()
            ->where('status', 'approved')
            ->with('garage:id,raison_sociale')
            ->orderByDesc('created_at')
            ->paginate($perPage);

        return response()->json($temoignages);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nom_client' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'min:10', 'max:1000'],
            'note' => ['nullable', 'integer', 'min:1', 'max:5'],
            'garage_id' => ['nullable', 'exists:garages,id'],
        ]);

        $temoignage = Temoignage::query()->create([
            'nom_client' => $validated['nom_client'],
            'message' => $validated['message'],
            'note' => $validated['note'] ?? 5,
            'garage_id' => $validated['garage_id'] ?? null,
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Témoignage soumis avec succès. Il sera publié après validation par l\'administrateur.',
            'temoignage' => $temoignage,
        ], 201);
    }
}
