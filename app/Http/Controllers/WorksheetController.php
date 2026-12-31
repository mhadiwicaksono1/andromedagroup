<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Worksheet;
use App\Models\WorksheetItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WorksheetController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');
        $status = $request->query('status');
        $customerId = $request->query('customer_id');

        $query = Worksheet::with(['items.customer', 'user']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_lembar_kerja', 'like', "%{$search}%")
                  ->orWhere('nomor_smu', 'like', "%{$search}%")
                  ->orWhere('keterangan', 'like', "%{$search}%")
                  ->orWhereHas('items.customer', function ($c) use ($search) {
                      $c->where('nama', 'like', "%{$search}%")
                        ->orWhere('kode_customer', 'like', "%{$search}%");
                  });
            });
        }

        if ($status && in_array($status, ['draft', 'selesai', 'dinotakan'])) {
            $query->where('status', $status);
        }

        if ($customerId) {
            $query->whereHas('items', function ($i) use ($customerId) {
                $i->where('customer_id', $customerId);
            });
        }

        $worksheets = $query->latest('tanggal')->latest('id')->paginate(10)->withQueryString();
        $customers = Customer::where('status', 'active')->orderBy('nama')->get();

        return view('worksheets.index', compact('worksheets', 'customers', 'search', 'status', 'customerId'));
    }

    public function create()
    {
        $nextNumber = Worksheet::generateNumber();
        $customers = Customer::where('status', 'active')->orderBy('nama')->get();
        $today = now()->toDateString();

        return view('worksheets.create', compact('nextNumber', 'customers', 'today'));
    }

    public function store(Request $request)
    {
        $tipe = $request->input('tipe', 'pecahan');
        $itemRules = $tipe === 'pernama' ? 'required|array|size:1' : 'required|array|min:1';

        // Auto-heal duplicate or missing nomor_lembar_kerja
        $nomor = $request->input('nomor_lembar_kerja');
        if (!$nomor || Worksheet::withTrashed()->where('nomor_lembar_kerja', $nomor)->exists()) {
            $request->merge(['nomor_lembar_kerja' => Worksheet::generateNumber()]);
        }

        $validated = $request->validate([
            'nomor_lembar_kerja' => 'required|string|max:50|unique:worksheets,nomor_lembar_kerja',
            'tanggal' => 'required|date',
            'nomor_smu' => 'required|string|max:50',
            'koli_smu' => 'nullable|integer|min:1',
            'berat_smu' => 'nullable|numeric|min:0.01',
            'origin' => 'nullable|string|max:20',
            'tipe' => 'required|in:pecahan,pernama',
            'keterangan' => 'nullable|string',
            'status' => 'required|in:draft,selesai',
            'items' => $itemRules,
            'items.*.customer_id' => 'required|exists:customers,id',
            'items.*.marking' => 'nullable|string|max:100',
            'items.*.origin' => 'nullable|string|max:20',
            'items.*.jumlah_koli' => 'required|integer|min:1',
            'items.*.berat_kg' => 'required|numeric|min:0.01',
            'items.*.tarif_per_kg' => 'required|numeric|min:0',
            'items.*.keterangan' => 'nullable|string',
        ], [
            'nomor_lembar_kerja.required' => 'Nomor lembar kerja wajib diisi.',
            'nomor_lembar_kerja.unique' => 'Nomor lembar kerja sudah digunakan di sistem.',
            'tanggal.required' => 'Tanggal transaksi wajib diisi.',
            'nomor_smu.required' => 'Nomor Master SMU wajib diisi.',
            'items.required' => 'Minimal harus ada 1 baris kargo pelanggan.',
            'items.size' => 'Tipe Pernama hanya boleh berisi tepat 1 baris pelanggan.',
            'items.min' => 'Minimal harus ada 1 baris kargo pelanggan.',
            'items.*.customer_id.required' => 'Customer pada setiap baris kargo wajib dipilih.',
            'items.*.customer_id.exists' => 'Customer yang dipilih tidak ditemukan di sistem.',
            'items.*.jumlah_koli.required' => 'Jumlah koli pada setiap baris kargo wajib diisi.',
            'items.*.jumlah_koli.min' => 'Jumlah koli minimal 1.',
            'items.*.berat_kg.required' => 'Berat (kg) pada setiap baris kargo wajib diisi.',
            'items.*.berat_kg.min' => 'Berat (kg) minimal 0.01 kg.',
            'items.*.tarif_per_kg.required' => 'Tarif per kg wajib diisi.',
        ]);

        // Validasi Kondisi 1 & 2:
        // 1. Koli SMU dan total koli detail harus sama
        // 2. Total kg detail boleh lebih atau sama dengan kg SMU, tapi TIDAK boleh lebih kecil
        $totalKoliDetail = (int) collect($validated['items'])->sum('jumlah_koli');
        $totalKgDetail = (float) collect($validated['items'])->sum('berat_kg');

        $koliSmu = isset($validated['koli_smu']) && $validated['koli_smu'] !== null ? (int) $validated['koli_smu'] : null;
        $beratSmu = isset($validated['berat_smu']) && $validated['berat_smu'] !== null ? (float) $validated['berat_smu'] : null;

        $customErrors = [];

        // Tolak jika ada Nomor SMU yang sama pada tanggal yang sama (tanda strip tetap diperhitungkan)
        $trimmedSmu = trim($validated['nomor_smu']);
        $duplicateSmuExists = Worksheet::whereDate('tanggal', $validated['tanggal'])
            ->whereRaw('LOWER(TRIM(nomor_smu)) = ?', [strtolower($trimmedSmu)])
            ->exists();

        if ($duplicateSmuExists) {
            $tglFormatted = \Carbon\Carbon::parse($validated['tanggal'])->format('d/m/Y');
            $customErrors['nomor_smu'] = "Nomor SMU \"{$trimmedSmu}\" sudah terdaftar pada tanggal {$tglFormatted}.";
        }

        if ($koliSmu !== null && $koliSmu !== $totalKoliDetail) {
            $customErrors['koli_smu'] = 'Jumlah koli pada SMU dan detail tidak sesuai.';
        }

        if ($beratSmu !== null && $totalKgDetail < $beratSmu) {
            $customErrors['berat_smu'] = 'Total berat (kg) pada detail tidak boleh lebih kecil dari berat SMU.';
        }

        if (!empty($customErrors)) {
            return redirect()->back()
                ->withInput()
                ->withErrors($customErrors)
                ->with('error', reset($customErrors));
        }

        try {
            return DB::transaction(function () use ($validated, $trimmedSmu) {
                $worksheet = Worksheet::create([
                    'nomor_lembar_kerja' => $validated['nomor_lembar_kerja'],
                    'tanggal' => $validated['tanggal'],
                    'nomor_smu' => $trimmedSmu,
                    'koli_smu' => $validated['koli_smu'] ?? null,
                    'berat_smu' => $validated['berat_smu'] ?? null,
                    'origin' => $validated['origin'] ?? 'lop',
                    'tipe' => $validated['tipe'],
                    'keterangan' => $validated['keterangan'] ?? null,
                    'status' => $validated['status'],
                    'user_id' => auth()->id(),
                ]);

                $customerIds = collect($validated['items'])->pluck('customer_id')->unique()->all();
                $customersMap = Customer::whereIn('id', $customerIds)->get()->keyBy('id');

                foreach ($validated['items'] as $itemData) {
                    $customer = $customersMap->get($itemData['customer_id']);
                    $totalBiaya = $customer
                        ? $customer->calculateItemTotal((float) $itemData['berat_kg'], (float) $itemData['tarif_per_kg'])
                        : (float) round((float) $itemData['berat_kg'] * (float) $itemData['tarif_per_kg']);

                    WorksheetItem::create([
                        'worksheet_id' => $worksheet->id,
                        'customer_id' => $itemData['customer_id'],
                        'marking' => $itemData['marking'] ?? null,
                        'origin' => $itemData['origin'] ?? $validated['origin'] ?? 'lop',
                        'jumlah_koli' => $itemData['jumlah_koli'],
                        'berat_kg' => $itemData['berat_kg'],
                        'tarif_per_kg' => $itemData['tarif_per_kg'],
                        'total_biaya' => $totalBiaya,
                        'keterangan' => $itemData['keterangan'] ?? null,
                        'status' => $validated['status'],
                    ]);
                }

                $worksheet->recalculateTotals();

                return redirect()->route('worksheets.show', $worksheet)
                    ->with('success', 'Lembar kerja ' . $worksheet->nomor_lembar_kerja . ' (' . strtoupper($validated['tipe']) . ') berhasil disimpan!');
            });
        } catch (\Throwable $e) {
            report($e);
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal menyimpan lembar kerja: ' . $e->getMessage());
        }
    }

    public function show(Worksheet $worksheet)
    {
        $worksheet->load(['items.customer', 'items.invoice', 'user']);
        return view('worksheets.show', compact('worksheet'));
    }

    public function edit(Worksheet $worksheet)
    {
        if ($worksheet->isLockedFromEditing()) {
            return redirect()->route('worksheets.show', $worksheet)
                ->with('error', 'Lembar kerja yang sudah atau sebagian sudah dinotakan tidak dapat diedit.');
        }

        $worksheet->load('items.customer');
        $customers = Customer::where('status', 'active')->orderBy('nama')->get();

        return view('worksheets.edit', compact('worksheet', 'customers'));
    }

    public function update(Request $request, Worksheet $worksheet)
    {
        if ($worksheet->isLockedFromEditing()) {
            return redirect()->route('worksheets.show', $worksheet)
                ->with('error', 'Lembar kerja yang sudah atau sebagian sudah dinotakan tidak dapat diedit.');
        }

        $tipe = $request->input('tipe', $worksheet->tipe ?? 'pecahan');
        $itemRules = $tipe === 'pernama' ? 'required|array|size:1' : 'required|array|min:1';

        $validated = $request->validate([
            'nomor_lembar_kerja' => 'required|string|max:50|unique:worksheets,nomor_lembar_kerja,' . $worksheet->id,
            'tanggal' => 'required|date',
            'nomor_smu' => 'required|string|max:50',
            'koli_smu' => 'nullable|integer|min:1',
            'berat_smu' => 'nullable|numeric|min:0.01',
            'origin' => 'nullable|string|max:20',
            'tipe' => 'required|in:pecahan,pernama',
            'keterangan' => 'nullable|string',
            'status' => 'required|in:draft,selesai',
            'items' => $itemRules,
            'items.*.customer_id' => 'required|exists:customers,id',
            'items.*.marking' => 'nullable|string|max:100',
            'items.*.origin' => 'nullable|string|max:20',
            'items.*.jumlah_koli' => 'required|integer|min:1',
            'items.*.berat_kg' => 'required|numeric|min:0.01',
            'items.*.tarif_per_kg' => 'required|numeric|min:0',
            'items.*.keterangan' => 'nullable|string',
        ], [
            'nomor_lembar_kerja.required' => 'Nomor lembar kerja wajib diisi.',
            'nomor_lembar_kerja.unique' => 'Nomor lembar kerja sudah digunakan di sistem.',
            'tanggal.required' => 'Tanggal transaksi wajib diisi.',
            'nomor_smu.required' => 'Nomor Master SMU wajib diisi.',
            'items.required' => 'Minimal harus ada 1 baris kargo pelanggan.',
            'items.size' => 'Tipe Pernama hanya boleh berisi tepat 1 baris pelanggan.',
            'items.min' => 'Minimal harus ada 1 baris kargo pelanggan.',
            'items.*.customer_id.required' => 'Customer pada setiap baris kargo wajib dipilih.',
            'items.*.customer_id.exists' => 'Customer yang dipilih tidak ditemukan di sistem.',
            'items.*.jumlah_koli.required' => 'Jumlah koli pada setiap baris kargo wajib diisi.',
            'items.*.jumlah_koli.min' => 'Jumlah koli minimal 1.',
            'items.*.berat_kg.required' => 'Berat (kg) pada setiap baris kargo wajib diisi.',
            'items.*.berat_kg.min' => 'Berat (kg) minimal 0.01 kg.',
            'items.*.tarif_per_kg.required' => 'Tarif per kg wajib diisi.',
        ]);

        // Validasi Kondisi 1 & 2:
        // 1. Koli SMU dan total koli detail harus sama
        // 2. Total kg detail boleh lebih atau sama dengan kg SMU, tapi TIDAK boleh lebih kecil
        $totalKoliDetail = (int) collect($validated['items'])->sum('jumlah_koli');
        $totalKgDetail = (float) collect($validated['items'])->sum('berat_kg');

        $koliSmu = isset($validated['koli_smu']) && $validated['koli_smu'] !== null ? (int) $validated['koli_smu'] : null;
        $beratSmu = isset($validated['berat_smu']) && $validated['berat_smu'] !== null ? (float) $validated['berat_smu'] : null;

        $customErrors = [];

        // Tolak jika ada Nomor SMU yang sama pada tanggal yang sama (tanda strip tetap diperhitungkan)
        $trimmedSmu = trim($validated['nomor_smu']);
        $duplicateSmuExists = Worksheet::whereDate('tanggal', $validated['tanggal'])
            ->whereRaw('LOWER(TRIM(nomor_smu)) = ?', [strtolower($trimmedSmu)])
            ->where('id', '!=', $worksheet->id)
            ->exists();

        if ($duplicateSmuExists) {
            $tglFormatted = \Carbon\Carbon::parse($validated['tanggal'])->format('d/m/Y');
            $customErrors['nomor_smu'] = "Nomor SMU \"{$trimmedSmu}\" sudah terdaftar pada tanggal {$tglFormatted}.";
        }

        if ($koliSmu !== null && $koliSmu !== $totalKoliDetail) {
            $customErrors['koli_smu'] = 'Jumlah koli pada SMU dan detail tidak sesuai.';
        }

        if ($beratSmu !== null && $totalKgDetail < $beratSmu) {
            $customErrors['berat_smu'] = 'Total berat (kg) pada detail tidak boleh lebih kecil dari berat SMU.';
        }

        if (!empty($customErrors)) {
            return redirect()->back()
                ->withInput()
                ->withErrors($customErrors)
                ->with('error', reset($customErrors));
        }

        try {
            return DB::transaction(function () use ($validated, $worksheet, $trimmedSmu) {
                $worksheet->update([
                    'nomor_lembar_kerja' => $validated['nomor_lembar_kerja'],
                    'tanggal' => $validated['tanggal'],
                    'nomor_smu' => $trimmedSmu,
                    'koli_smu' => $validated['koli_smu'] ?? null,
                    'berat_smu' => $validated['berat_smu'] ?? null,
                    'origin' => $validated['origin'] ?? 'lop',
                    'tipe' => $validated['tipe'],
                    'keterangan' => $validated['keterangan'] ?? null,
                    'status' => $validated['status'],
                ]);

                // Recreate items
                $worksheet->items()->forceDelete();

                $customerIds = collect($validated['items'])->pluck('customer_id')->unique()->all();
                $customersMap = Customer::whereIn('id', $customerIds)->get()->keyBy('id');

                foreach ($validated['items'] as $itemData) {
                    $customer = $customersMap->get($itemData['customer_id']);
                    $totalBiaya = $customer
                        ? $customer->calculateItemTotal((float) $itemData['berat_kg'], (float) $itemData['tarif_per_kg'])
                        : (float) round((float) $itemData['berat_kg'] * (float) $itemData['tarif_per_kg']);

                    WorksheetItem::create([
                        'worksheet_id' => $worksheet->id,
                        'customer_id' => $itemData['customer_id'],
                        'marking' => $itemData['marking'] ?? null,
                        'origin' => $itemData['origin'] ?? $validated['origin'] ?? 'lop',
                        'jumlah_koli' => $itemData['jumlah_koli'],
                        'berat_kg' => $itemData['berat_kg'],
                        'tarif_per_kg' => $itemData['tarif_per_kg'],
                        'total_biaya' => $totalBiaya,
                        'keterangan' => $itemData['keterangan'] ?? null,
                        'status' => $validated['status'],
                    ]);
                }

                $worksheet->recalculateTotals();

                return redirect()->route('worksheets.show', $worksheet)
                    ->with('success', 'Lembar kerja berhasil diperbarui!');
            });
        } catch (\Throwable $e) {
            report($e);
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal memperbarui lembar kerja: ' . $e->getMessage());
        }
    }

    public function updateStatus(Request $request, Worksheet $worksheet)
    {
        $validated = $request->validate([
            'status' => 'required|in:draft,selesai',
        ]);

        if ($worksheet->isLockedFromEditing()) {
            return redirect()->back()->with('error', 'Lembar kerja sudah atau sebagian sudah dinotakan dan tidak dapat diubah statusnya.');
        }

        $worksheet->update(['status' => $validated['status']]);
        $worksheet->items()->where('status', '!=', 'dinotakan')->update(['status' => $validated['status']]);

        return redirect()->back()->with('success', "Status lembar kerja diubah menjadi " . strtoupper($validated['status']));
    }

    public function destroy(Worksheet $worksheet)
    {
        // Prevent delete if any item is already invoiced
        if ($worksheet->items()->whereNotNull('invoice_id')->exists() || $worksheet->status === 'dinotakan') {
            return redirect()->back()->with('error', 'Lembar kerja ini tidak dapat dihapus karena sebagian atau seluruh muatannya sudah diterbitkan ke Nota Penagihan.');
        }

        $nomor = $worksheet->nomor_lembar_kerja;

        DB::transaction(function () use ($worksheet) {
            $worksheet->items()->delete(); // Soft delete child items
            $worksheet->delete(); // Soft delete worksheet
        });

        return redirect()->route('worksheets.index')->with('success', "Lembar kerja {$nomor} berhasil dihapus (Soft Delete).");
    }

    public function unbilled(Request $request)
    {
        $search = $request->query('search');

        $query = Customer::where('status', 'active')
            ->whereHas('worksheetItems', function ($q) {
                $q->where('status', 'selesai')
                  ->whereNull('invoice_id');
            })
            ->with(['worksheetItems' => function ($q) {
                $q->where('status', 'selesai')
                  ->whereNull('invoice_id')
                  ->with('worksheet');
            }]);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('kode_customer', 'like', "%{$search}%");
            });
        }

        $customers = $query->orderBy('nama')->paginate(15)->withQueryString();

        $allUnbilledItems = WorksheetItem::where('status', 'selesai')
            ->whereNull('invoice_id')
            ->get();

        $summary = [
            'total_customer' => Customer::whereHas('worksheetItems', fn($q) => $q->where('status', 'selesai')->whereNull('invoice_id'))->count(),
            'total_lk' => $allUnbilledItems->count(),
            'total_berat' => (float) $allUnbilledItems->sum('berat_kg'),
            'total_koli' => (int) $allUnbilledItems->sum('jumlah_koli'),
            'total_biaya' => (float) $allUnbilledItems->sum('total_biaya'),
        ];

        return view('worksheets.unbilled', compact('customers', 'summary', 'search'));
    }

    public function unpaidIas(Request $request)
    {
        $search = $request->query('search');
        $status = $request->query('status');
        $customerId = $request->query('customer_id');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        $query = Worksheet::unpaidIas()->with(['items.customer', 'user']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_lembar_kerja', 'like', "%{$search}%")
                  ->orWhere('nomor_smu', 'like', "%{$search}%")
                  ->orWhere('keterangan', 'like', "%{$search}%")
                  ->orWhereHas('items.customer', function ($c) use ($search) {
                      $c->where('nama', 'like', "%{$search}%")
                        ->orWhere('kode_customer', 'like', "%{$search}%");
                  });
            });
        }

        if ($status && in_array($status, ['draft', 'selesai', 'dinotakan'])) {
            $query->where('status', $status);
        }

        if ($customerId) {
            $query->whereHas('items', function ($i) use ($customerId) {
                $i->where('customer_id', $customerId);
            });
        }

        if ($startDate && $endDate) {
            $query->whereBetween('tanggal', [$startDate, $endDate]);
        } elseif ($startDate) {
            $query->whereDate('tanggal', '>=', $startDate);
        } elseif ($endDate) {
            $query->whereDate('tanggal', '<=', $endDate);
        }

        $summaryQuery = clone $query;
        $summaryAll = $summaryQuery->get();

        $summary = [
            'total_lk' => $summaryAll->count(),
            'total_draft' => $summaryAll->where('status', 'draft')->count(),
            'total_koli' => (int) $summaryAll->sum('total_koli'),
            'total_berat' => (float) $summaryAll->sum('total_berat_kg'),
            'total_biaya' => (float) $summaryAll->sum('total_biaya'),
        ];

        $worksheets = $query->latest('tanggal')->latest('id')->paginate(15)->withQueryString();
        $customers = Customer::where('status', 'active')->orderBy('nama')->get();

        return view('worksheets.unpaid_ias', compact(
            'worksheets',
            'customers',
            'summary',
            'search',
            'status',
            'customerId',
            'startDate',
            'endDate'
        ));
    }
}
