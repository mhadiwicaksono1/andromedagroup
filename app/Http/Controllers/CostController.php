<?php

namespace App\Http\Controllers;

use App\Models\Cost;
use Illuminate\Http\Request;

class CostController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');
        $startDate = $request->query('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->query('end_date', now()->endOfMonth()->toDateString());

        $query = Cost::with('user');

        if ($startDate && $endDate) {
            $query->whereBetween('tanggal', [$startDate, $endDate]);
        } elseif ($startDate) {
            $query->whereDate('tanggal', '>=', $startDate);
        } elseif ($endDate) {
            $query->whereDate('tanggal', '<=', $endDate);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_biaya', 'like', "%{$search}%")
                  ->orWhere('kategori', 'like', "%{$search}%")
                  ->orWhere('keterangan', 'like', "%{$search}%");
            });
        }

        $totalPeriode = (float) (clone $query)->sum('nominal');
        $totalCount = (clone $query)->count();
        $totalBulanIni = (float) Cost::whereBetween('tanggal', [
            now()->startOfMonth()->toDateString(),
            now()->endOfMonth()->toDateString(),
        ])->sum('nominal');

        $costs = $query->orderBy('tanggal', 'desc')->orderBy('id', 'desc')->paginate(15)->withQueryString();

        return view('costs.index', compact(
            'costs',
            'search',
            'startDate',
            'endDate',
            'totalPeriode',
            'totalCount',
            'totalBulanIni'
        ));
    }

    public function create()
    {
        $today = now()->toDateString();
        return view('costs.create', compact('today'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'tanggal' => 'required|date',
            'nama_biaya' => 'required|string|max:255',
            'kategori' => 'nullable|string|max:100',
            'nominal' => 'required|numeric|min:0.01',
            'keterangan' => 'nullable|string',
        ], [
            'tanggal.required' => 'Tanggal biaya wajib diisi.',
            'nama_biaya.required' => 'Nama / uraian biaya wajib diisi.',
            'nominal.required' => 'Nominal biaya wajib diisi.',
            'nominal.min' => 'Nominal biaya harus lebih dari 0.',
        ]);

        $validated['user_id'] = auth()->id();

        Cost::create($validated);

        return redirect()->route('costs.index')
            ->with('success', 'Data cost "' . $validated['nama_biaya'] . '" berhasil ditambahkan.');
    }

    public function edit(Cost $cost)
    {
        return view('costs.edit', compact('cost'));
    }

    public function update(Request $request, Cost $cost)
    {
        $validated = $request->validate([
            'tanggal' => 'required|date',
            'nama_biaya' => 'required|string|max:255',
            'kategori' => 'nullable|string|max:100',
            'nominal' => 'required|numeric|min:0.01',
            'keterangan' => 'nullable|string',
        ], [
            'tanggal.required' => 'Tanggal biaya wajib diisi.',
            'nama_biaya.required' => 'Nama / uraian biaya wajib diisi.',
            'nominal.required' => 'Nominal biaya wajib diisi.',
            'nominal.min' => 'Nominal biaya harus lebih dari 0.',
        ]);

        $cost->update($validated);

        return redirect()->route('costs.index')
            ->with('success', 'Data cost "' . $validated['nama_biaya'] . '" berhasil diperbarui.');
    }

    public function destroy(Cost $cost)
    {
        $nama = $cost->nama_biaya;
        $cost->delete();

        return redirect()->route('costs.index')
            ->with('success', 'Data cost "' . $nama . '" berhasil dihapus.');
    }
}
