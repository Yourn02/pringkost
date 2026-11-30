<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KostSubscription;
use App\Notifications\GeneralNotification;
use Illuminate\Http\Request;

class AdminSubscriptionController extends Controller
{
    public const REJECTION_REASONS = [
        'Nominal tidak sesuai',
        'Bukti transfer buram / tidak jelas',
        'Bukti transfer tidak valid',
        'Salah memilih unit kost',
    ];

    public function index(Request $request)
    {
        $query = KostSubscription::with(['kost', 'user'])->latest();

        if ($request->filled('status') && in_array($request->status, ['pending', 'approved', 'rejected'])) {
            $query->where('status', $request->status);
        }

        $subscriptions = $query->paginate(10)->withQueryString();

        return view('admin.subscriptions.index', [
            'subscriptions' => $subscriptions,
            'rejectionReasons' => self::REJECTION_REASONS,
        ]);
    }

    public function approve($id)
    {
        $subscription = KostSubscription::with(['kost', 'user'])->findOrFail($id);

        $startDate = now();
        $endDate = now()->copy()->addYear();
        $templateNote = 'Pembayaran valid. Masa aktif 1 tahun berlaku s/d ' . $endDate->format('d M Y') . '.';

        $subscription->update([
            'status' => 'approved',
            'rejection_reason' => $templateNote,
            'starts_at' => $startDate,
            'expires_at' => $endDate,
        ]);

        if ($subscription->kost) {
            $subscription->kost->update([
                'active_until' => $endDate,
                'status' => $subscription->kost->status === 'expired' ? 'pending' : $subscription->kost->status,
            ]);
        }

        if ($subscription->user) {
            /** @var \App\Models\User $owner */
            $owner = $subscription->user;
            $kostName = $subscription->kost->name ?? 'Kost';

            $owner->notify(new GeneralNotification([
                'title' => 'Pembayaran Tahunan Disetujui',
                'message' => "Pembayaran tahunan kost \"{$kostName}\" disetujui. {$templateNote}",
                'url' => route('owner.subscriptions.index'),
            ]));
        }

        return back()->with(
            'success',
            'Pembayaran tahunan disetujui. Masa aktif kost berlaku sampai ' . $endDate->format('d M Y') . '.'
        );
    }

    public function reject(Request $request, $id)
    {
        $request->validate([
            'rejection_reason' => ['required', 'string', 'in:' . implode(',', self::REJECTION_REASONS)],
        ]);

        $subscription = KostSubscription::with(['kost', 'user'])->findOrFail($id);

        $subscription->update([
            'status' => 'rejected',
            'rejection_reason' => $request->rejection_reason,
            'starts_at' => null,
            'expires_at' => null,
        ]);

        if ($subscription->kost && $subscription->kost->active_until) {
            $subscription->kost->update([
                'active_until' => null,
            ]);
        }

        if ($subscription->user) {
            /** @var \App\Models\User $owner */
            $owner = $subscription->user;
            $kostName = $subscription->kost->name ?? 'Kost';

            $owner->notify(new GeneralNotification([
                'title' => 'Pembayaran Tahunan Ditolak',
                'message' => "Pembayaran tahunan kost \"{$kostName}\" ditolak. Keterangan: {$request->rejection_reason}",
                'url' => route('owner.subscriptions.index'),
            ]));
        }

        return back()->with('success', 'Pembayaran tahunan ditolak.');
    }

    public function updateDecision(Request $request, $id)
    {
        $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'rejection_reason' => ['nullable', 'string', 'in:' . implode(',', self::REJECTION_REASONS)],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $subscription = KostSubscription::with(['kost', 'user'])->findOrFail($id);

        if ($request->decision === 'approved') {
            $startDate = $subscription->starts_at ?? now();
            $endDate = $subscription->expires_at ?? now()->copy()->addYear();
            $note = filled($request->note)
                ? trim($request->note)
                : 'Pembayaran valid. Masa aktif 1 tahun berlaku s/d ' . $endDate->format('d M Y') . '.';

            $subscription->update([
                'status' => 'approved',
                'rejection_reason' => $note,
                'starts_at' => $startDate,
                'expires_at' => $endDate,
            ]);

            if ($subscription->kost) {
                $subscription->kost->update([
                    'active_until' => $endDate,
                    'status' => $subscription->kost->status === 'expired' ? 'pending' : $subscription->kost->status,
                ]);
            }

            if ($subscription->user) {
                /** @var \App\Models\User $owner */
                $owner = $subscription->user;
                $kostName = $subscription->kost->name ?? 'Kost';

                $owner->notify(new GeneralNotification([
                    'title' => 'Keputusan Langganan Diperbarui',
                    'message' => "Status pembayaran tahunan kost \"{$kostName}\" diperbarui menjadi Disetujui. {$note}",
                    'url' => route('owner.subscriptions.index'),
                ]));
            }

            return back()->with('success', 'Keputusan langganan diperbarui menjadi Disetujui.');
        }

        $request->validate([
            'rejection_reason' => ['required', 'string', 'in:' . implode(',', self::REJECTION_REASONS)],
        ]);

        $subscription->update([
            'status' => 'rejected',
            'rejection_reason' => $request->rejection_reason,
            'starts_at' => null,
            'expires_at' => null,
        ]);

        if ($subscription->kost) {
            $subscription->kost->update([
                'active_until' => null,
            ]);
        }

        if ($subscription->user) {
            /** @var \App\Models\User $owner */
            $owner = $subscription->user;
            $kostName = $subscription->kost->name ?? 'Kost';

            $owner->notify(new GeneralNotification([
                'title' => 'Keputusan Langganan Diubah (Ditolak)',
                'message' => "Pembayaran tahunan kost \"{$kostName}\" diubah menjadi Ditolak. Keterangan: {$request->rejection_reason}",
                'url' => route('owner.subscriptions.index'),
            ]));
        }

        return back()->with('success', 'Keputusan langganan berhasil diubah menjadi Ditolak.');
    }
}