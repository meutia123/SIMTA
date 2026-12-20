<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TuAccountApprovalController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:pending,rejected,semua'],
            'q' => ['nullable', 'string', 'max:255'],
        ]);
        $status = $filters['status'] ?? 'pending';
        $query = User::where('role', 'mahasiswa');

        if ($status !== 'semua') {
            $query->where('account_status', $status);
        } else {
            $query->whereIn('account_status', ['pending', 'rejected']);
        }

        if (! empty($filters['q'])) {
            $search = trim($filters['q']);
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('nim', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            });
        }

        return view('tu.akun-pendaftar', [
            'accounts' => $query->latest()->get(),
            'filters' => ['status' => $status, 'q' => $filters['q'] ?? ''],
            'pendingCount' => User::where('role', 'mahasiswa')
                ->where('account_status', 'pending')
                ->count(),
        ]);
    }

    public function approve(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'mahasiswa', 404);
        abort_if($user->account_status !== 'pending', 409, 'Akun ini tidak lagi menunggu persetujuan.');
        abort_unless($user->hasVerifiedEmail(), 422, 'Email harus diverifikasi sebelum akun disetujui.');

        $user->forceFill([
            'account_status' => 'approved',
            'account_approved_at' => now(),
            'account_approved_by' => $request->user()->id,
            'account_rejection_reason' => null,
        ])->save();

        return back()->with('success', 'Akun '.$user->name.' berhasil disetujui.');
    }

    public function reject(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'mahasiswa', 404);
        abort_if($user->account_status !== 'pending', 409, 'Akun ini tidak lagi menunggu keputusan.');

        $validated = $request->validate([
            'alasan' => ['required', 'string', 'max:2000'],
        ]);

        $user->forceFill([
            'account_status' => 'rejected',
            'account_approved_at' => null,
            'account_approved_by' => null,
            'account_rejection_reason' => $validated['alasan'],
        ])->save();

        return back()->with('success', 'Pendaftaran '.$user->name.' ditolak.');
    }
}
