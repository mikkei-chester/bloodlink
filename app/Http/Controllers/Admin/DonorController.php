<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DonorProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

use App\Models\AuditLog;

class DonorController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $donors = DonorProfile::with(['user', 'verifier'])
            ->when($request->q, fn ($q, $v) =>
                $q->whereHas('user', fn ($qq) =>
                    $qq->where('name', 'like', "%{$v}%")
                       ->orWhere('email', 'like', "%{$v}%")
                ))
            ->when($request->blood_type, fn ($q, $v) => $q->where('blood_type', $v))
            ->when($request->status,     fn ($q, $v) => $q->where('verification_status', $v))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.donors.index', [
            'donors'       => $donors,
            'pendingCount' => DonorProfile::where('verification_status', 'pending')->count(),
            'counts'       => DonorProfile::selectRaw('verification_status, count(*) as total')
                ->groupBy('verification_status')
                ->pluck('total', 'verification_status'),
        ]);
    }

    public function approve(DonorProfile $donor)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $donor->update([
            'verification_status' => 'approved',
            'verified_at'         => now(),
            'verified_by'         => auth()->id(),
        ]);

        AuditLog::record('Donor Verified', "{$donor->user->name}'s donor card was approved.");

        $donor->user->notify(new \App\Notifications\DonorVerificationUpdated($donor, 'approved'));

        return back()->with('success', "{$donor->user->name} has been approved.");
    }

    public function reject(Request $request, DonorProfile $donor)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $data = $request->validate(['note' => 'nullable|string|max:1000']);

        $donor->update([
            'verification_status' => 'rejected',
            'verified_at'         => now(),
            'verified_by'         => auth()->id(),
            'rejection_note'      => $data['note'] ?? null,
        ]);

        AuditLog::record('Donor Rejected', "{$donor->user->name}'s donor card was rejected.");

        $donor->user->notify(new \App\Notifications\DonorVerificationUpdated($donor, 'rejected'));

        return back()->with('success', "{$donor->user->name} has been rejected.");
    }

    public function document(DonorProfile $donor)
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        abort_unless($donor->id_document_path, 404);

        if (! Storage::disk('local')->exists($donor->id_document_path)) {
            return back()->with('error', 'The donor card file is missing from storage.');
        }

        return Storage::disk('local')->response($donor->id_document_path);
    }
}