<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\GarageRegistrationSubmittedToAdmin;
use App\Models\Garage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GarageAuthController extends Controller
{
    public function register(Request $request)
    {
        $validated = $request->validate([
            'type' => ['required', 'string', 'in:garage,moto,vulcanisateur'],
            'raison_sociale' => ['required', 'string', 'max:255'],
            'rccm_ifu' => ['required', 'string', 'max:255'],
            'pays' => ['required', 'string', 'max:255'],
            'ville' => ['required', 'string', 'max:255'],
            'adresse' => ['required', 'string', 'max:255'],
            'telephone' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8'],

            'services' => ['nullable'],
            'description' => ['nullable', 'string'],
            'horaires' => ['nullable', 'string'],

            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
        ]);

        $user = User::query()->create([
            'name' => $validated['raison_sociale'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => 'garage',
        ]);

        // Documents retirés - plus nécessaires lors de l'inscription

        $services = null;
        if ($request->has('services')) {
            $services = is_array($request->input('services'))
                ? $request->input('services')
                : array_filter(array_map('trim', explode(',', (string) $request->input('services'))));
        }

        $garage = Garage::query()->create([
            'user_id' => $user->id,
            'type' => $validated['type'],
            'raison_sociale' => $validated['raison_sociale'],
            'rccm_ifu' => $validated['rccm_ifu'],
            'pays' => $validated['pays'],
            'ville' => $validated['ville'],
            'adresse' => $validated['adresse'],
            'telephone' => $validated['telephone'],
            'email' => $validated['email'],
            'services' => $services,
            'description' => $validated['description'] ?? null,
            'horaires' => $validated['horaires'] ?? null,
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'legal_document_path' => null, // Plus requis lors de l'inscription
            'audio_path' => null, // Plus requis lors de l'inscription
            'status' => 'pending',
            // Pas d'abonnement par défaut lors de l'inscription
            // Le garage devra choisir son abonnement (standard ou premium) après validation
            'subscription_tier' => null,
        ]);

        $adminEmail = env('ADMIN_EMAIL');
        if (is_string($adminEmail) && $adminEmail !== '') {
            try {
                Mail::to($adminEmail)->send(new GarageRegistrationSubmittedToAdmin($garage));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return response()->json([
            'message' => 'Registration submitted. Awaiting admin approval.',
            'garage' => [
                'id' => $garage->id,
                'status' => $garage->status,
            ],
        ], 201);
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()
            ->where('email', $validated['email'])
            ->where('role', 'garage')
            ->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid credentials.'],
            ]);
        }

        $garage = $user->garage;
        if (!$garage) {
            return response()->json(['message' => 'Garage profile not found.'], 404);
        }

        if ($garage->status !== 'approved') {
            return response()->json([
                'message' => 'Account not approved yet.',
                'status' => $garage->status,
            ], 403);
        }

        $token = $user->createToken('garage')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out.']);
    }
}
