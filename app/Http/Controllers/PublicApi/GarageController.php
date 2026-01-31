<?php

namespace App\Http\Controllers\PublicApi;

use App\Http\Controllers\Controller;
use App\Models\Garage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GarageController extends Controller
{
    public function index(Request $request)
    {
        $query = Garage::query()->where('status', 'approved');

        if ($request->filled('type')) {
            $type = strtolower(trim((string) $request->query('type')));
            if (in_array($type, ['garage', 'moto', 'vulcanisateur'], true)) {
                $query->where('type', $type);
            }
        }

        if ($request->filled('ville')) {
            $query->where('ville', 'like', '%'.$request->query('ville').'%');
        }

        if ($request->filled('secteur')) {
            $query->where('secteur', 'like', '%'.$request->query('secteur').'%');
        }

        if ($request->filled('langue')) {
            $langue = strtolower(trim((string) $request->query('langue')));
            if (in_array($langue, ['fr', 'en', 'local'], true)) {
                $query->where('langue', $langue);
            }
        }

        if ($request->filled('subscription_tier')) {
            $tier = strtolower(trim((string) $request->query('subscription_tier')));
            if (in_array($tier, ['standard', 'premium'], true)) {
                $query->where('subscription_tier', $tier);
            }
        }

        if ($request->filled('premium')) {
            $premium = filter_var($request->query('premium'), FILTER_VALIDATE_BOOL);
            $query->where('is_premium', $premium);
        }

        $lat = $request->query('lat');
        $lng = $request->query('lng');
        $radiusKm = $request->query('radius_km');
        $hasGeo = $lat !== null && $lng !== null && $radiusKm !== null;
        $radiusF = null;

        if ($hasGeo) {
            $latF = (float) $lat;
            $lngF = (float) $lng;
            $radiusF = (float) $radiusKm;

            if ($radiusF > 0) {
                $query
                    ->whereNotNull('latitude')
                    ->whereNotNull('longitude')
                    ->select('garages.*')
                    ->selectRaw(
                        '(6371 * acos(cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude)))) as distance',
                        [$latF, $lngF, $latF]
                    )
                    ->having('distance', '<=', $radiusF);
            }
        }

        // Trier : premium d'abord, puis distance (si disponible), puis nom
        $garages = $query
            ->orderByDesc('is_premium');
        
        if ($hasGeo && $radiusF !== null && $radiusF > 0) {
            $garages = $garages->orderBy('distance');
        }
        
        $garages = $garages
            ->orderBy('raison_sociale')
            ->paginate(20);

        return response()->json($garages);
    }

    public function show(Garage $garage)
    {
        if ($garage->status !== 'approved') {
            return response()->json(['message' => 'Not found.'], 404);
        }

        return response()->json($garage);
    }

    public function audio(Garage $garage)
    {
        $headers = [
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Allow-Methods' => 'GET, OPTIONS',
            'Access-Control-Allow-Headers' => 'Content-Type, Authorization',
            'Cross-Origin-Resource-Policy' => 'cross-origin',
        ];

        if ($garage->status !== 'approved') {
            return response()->json(['message' => 'Not found.'], 404)->withHeaders($headers);
        }

        if (!$garage->audio_path) {
            return response()->json(['message' => 'Not found.'], 404)->withHeaders($headers);
        }

        if (!Storage::disk('public')->exists($garage->audio_path)) {
            return response()->json(['message' => 'Not found.'], 404)->withHeaders($headers);
        }

        $contents = Storage::disk('public')->get($garage->audio_path);
        $ext = strtolower(pathinfo($garage->audio_path, PATHINFO_EXTENSION));
        $contentType = $ext === 'mp3' ? 'audio/mpeg' : ($ext === 'wav' ? 'audio/wav' : 'audio/webm');

        return response($contents, 200)
            ->withHeaders($headers)
            ->header('Content-Type', $contentType);
    }
}
