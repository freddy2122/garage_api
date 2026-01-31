<?php

namespace App\Http\Controllers\Garage;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;

class GarageMeController extends Controller
{
    public function me(Request $request)
    {
        $user = $request->user();
        $garage = $user->garage;

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
            'garage' => $garage,
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $garage = $user->garage;

        $validated = $request->validate([
            'raison_sociale' => ['sometimes', 'string', 'max:255'],
            'rccm_ifu' => ['sometimes', 'string', 'max:255'],
            'pays' => ['sometimes', 'string', 'max:255'],
            'ville' => ['sometimes', 'string', 'max:255'],
            'adresse' => ['sometimes', 'string', 'max:255'],
            'telephone' => ['sometimes', 'string', 'max:50'],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'services' => ['nullable'],
            'description' => ['nullable', 'string'],
            'horaires' => ['nullable', 'string'],
        ]);

        if (array_key_exists('raison_sociale', $validated)) {
            $user->update(['name' => $validated['raison_sociale']]);
        }

        if (array_key_exists('services', $validated)) {
            $validated['services'] = is_array($validated['services'])
                ? $validated['services']
                : array_filter(array_map('trim', explode(',', (string) $validated['services'])));
        }

        if (array_key_exists('email', $validated)) {
            $user->update(['email' => $validated['email']]);
        }

        $garage->update($validated);

        return response()->json(['message' => 'Profile updated.', 'garage' => $garage->fresh()]);
    }

    public function updateLocation(Request $request)
    {
        $garage = $request->user()->garage;

        $validated = $request->validate([
            'latitude' => ['nullable', 'numeric', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'required_with:latitude'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'ville' => ['required', 'string', 'max:255'],
            'pays' => ['required', 'string', 'max:255'],
        ]);

        $garage->update($validated);

        return response()->json(['message' => 'Location updated.', 'garage' => $garage->fresh()]);
    }

    public function uploadPhoto(Request $request)
    {
        $garage = $request->user()->garage;

        $validated = $request->validate([
            'photo' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'], // 5MB max
        ]);

        // Supprimer l'ancienne photo si elle existe
        if ($garage->photo_path && Storage::disk('public')->exists($garage->photo_path)) {
            Storage::disk('public')->delete($garage->photo_path);
        }

        // Sauvegarder la nouvelle photo
        $path = $request->file('photo')->store('garages/photos', 'public');
        $garage->update(['photo_path' => $path]);

        return response()->json([
            'message' => 'Photo uploaded successfully.',
            'garage' => $garage->fresh(),
        ]);
    }
}
