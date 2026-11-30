<?php

namespace App\Http\Controllers;

use App\Models\Kost;
use Illuminate\Http\Request;

class KostController extends Controller
{
    public function index(Request $request)
    {
        // Hanya ambil kost yang disetujui dan memiliki langganan tahunan aktif
        $query = Kost::published()->with(['images', 'facilities']);

        // 1. Pencarian berdasarkan Nama Kost atau Alamat
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%");
            });
        }

        // 2. Filter berdasarkan Tipe Kost (putra / putri / campur)
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // 3. Filter berdasarkan Rentang Harga
        if ($request->filled('min_price')) {
            $query->where('price', '>=', $request->min_price);
        }
        if ($request->filled('max_price')) {
            $query->where('price', '<=', $request->max_price);
        }

        // 4. Sorting / Pengurutan Harga & Terbaru
        if ($request->filled('sort')) {
            if ($request->sort == 'price_low') {
                $query->orderBy('price', 'asc');
            } elseif ($request->sort == 'price_high') {
                $query->orderBy('price', 'desc');
            } else {
                $query->latest();
            }
        } else {
            $query->latest();
        }

        // Ambil data dengan pagination agar tetap rapi
        $kosts = $query->paginate(12)->withQueryString();

        return view('kost.index', compact('kosts'));
    }

    // Fungsi detail kost publik (hanya bisa diakses jika kost aktif/published)
    public function show($id)
    {
        $kost = Kost::published()
            ->with(['images', 'facilities', 'user'])
            ->findOrFail($id);

        return view('kost.show', compact('kost'));
    }
}