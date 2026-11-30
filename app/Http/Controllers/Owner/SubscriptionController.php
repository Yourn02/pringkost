<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Kost;
use App\Models\KostSubscription;
use App\Models\User;
use App\Notifications\GeneralNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SubscriptionController extends Controller
{
    public const ANNUAL_FEE = 100000;

    public function index(Request $request)
    {
        $ownerId = Auth::id();

        $kosts = Kost::where('user_id', $ownerId)
            ->with(['subscriptions'])
            ->latest()
            ->get();

        $subscriptions = KostSubscription::where('user_id', $ownerId)
            ->with(['kost'])
            ->latest()
            ->get();

        $selectedKostId = $request->query('kost_id');

        return view('owner.subscriptions.index', [
            'kosts' => $kosts,
            'subscriptions' => $subscriptions,
            'annualFee' => self::ANNUAL_FEE,
            'selectedKostId' => $selectedKostId,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kost_id' => ['required', 'exists:kosts,id'],
            'proof_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        /** @var \App\Models\User|null $owner */
        $owner = Auth::user();

        if (! $owner) {
            abort(403);
        }

        $kost = Kost::where('id', $validated['kost_id'])
            ->where('user_id', $owner->id)
            ->firstOrFail();

        $proofPath = $request->file('proof_image')->store('subscriptions', 'public');

        KostSubscription::create([
            'kost_id' => $kost->id,
            'user_id' => $owner->id,
            'amount' => self::ANNUAL_FEE,
            'proof_image' => $proofPath,
            'status' => 'pending',
            'paid_at' => now(),
        ]);

        // 1. Notifikasi ke semua Admin
        $admins = User::where('role', 'admin')->get();
        foreach ($admins as $admin) {
            /** @var \App\Models\User $admin */
            $admin->notify(new GeneralNotification([
                'title' => 'Pembayaran Tahunan Kost Baru',
                'message' => "{$owner->name} mengajukan pembayaran tahunan untuk kost \"{$kost->name}\".",
                'url' => route('admin.subscriptions.index', ['status' => 'pending']),
            ]));
        }

        // 2. Notifikasi konfirmasi ke Owner
        $owner->notify(new GeneralNotification([
            'title' => 'Bukti Pembayaran Terkirim',
            'message' => "Pembayaran tahunan kost \"{$kost->name}\" sedang menunggu verifikasi administrator.",
            'url' => route('owner.subscriptions.index'),
        ]));

        return redirect()
            ->route('owner.subscriptions.index')
            ->with('success', 'Bukti pembayaran tahunan untuk kost "' . $kost->name . '" berhasil dikirim dan menunggu verifikasi admin.');
    }
}