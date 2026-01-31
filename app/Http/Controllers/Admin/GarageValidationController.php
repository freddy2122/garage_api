<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\GarageApprovedToGarage;
use App\Mail\GarageRejectedToGarage;
use App\Models\Garage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Mail;

class GarageValidationController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');

        $query = Garage::query();

        if ($status) {
            $query->where('status', $status);
        }

        $garages = $query->orderByDesc('created_at')->paginate(20);

        return response()->json($garages);
    }

    public function approve(Request $request, Garage $garage)
    {
        $garage->update([
            'status' => 'approved',
            'validated_at' => Date::now(),
            'rejection_reason' => null,
        ]);

        try {
            Mail::to($garage->email)->send(new GarageApprovedToGarage($garage));
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json(['message' => 'Garage approved.']);
    }

    public function reject(Request $request, Garage $garage)
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string'],
        ]);

        $garage->update([
            'status' => 'rejected',
            'validated_at' => null,
            'rejection_reason' => $validated['reason'] ?? null,
        ]);

        $garage->refresh();
        try {
            Mail::to($garage->email)->send(new GarageRejectedToGarage($garage));
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json(['message' => 'Garage rejected.']);
    }
}
