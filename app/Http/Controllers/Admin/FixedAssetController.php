<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\PeriodClosedException;
use App\Http\Controllers\Controller;
use App\Models\FixedAsset;
use App\Services\DepreciationService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class FixedAssetController extends Controller
{
    public function index(DepreciationService $service)
    {
        $assets  = FixedAsset::orderBy('asset_number')->get();
        $upTo    = Carbon::today()->subMonthNoOverflow()->endOfMonth();
        if (Carbon::today()->isLastOfMonth()) $upTo = Carbon::today();
        $pending = $service->preview($upTo);

        $totals = [
            'cost'    => $assets->sum('cost'),
            'accum'   => $assets->sum('accumulated_depreciation'),
            'nbv'     => $assets->sum(fn ($a) => $a->net_book_value),
            'monthly' => $assets->where('status', 'active')->sum(fn ($a) => $a->monthly_depreciation),
        ];

        return view('admin.accounting.fixed-assets.index', compact('assets', 'pending', 'totals', 'upTo'));
    }

    public function create()
    {
        return view('admin.accounting.fixed-assets.create', ['categories' => FixedAsset::CATEGORIES]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'                    => 'required|string|max:150',
            'category'                => 'required|in:' . implode(',', array_keys(FixedAsset::CATEGORIES)),
            'acquisition_date'        => 'required|date',
            'depreciation_start_date' => 'required|date|after_or_equal:acquisition_date',
            'cost'                    => 'required|numeric|min:1',
            'salvage_value'           => 'nullable|numeric|min:0|lte:cost',
            'useful_life_months'      => 'required|integer|min:1|max:600',
            'notes'                   => 'nullable|string|max:1000',
        ]);

        $data['salvage_value']      = $data['salvage_value'] ?? 0;
        $data['asset_account_code'] = FixedAsset::CATEGORIES[$data['category']][1];
        $data['asset_number']       = FixedAsset::nextNumber();

        $asset = FixedAsset::create($data);

        return redirect()->route('admin.accounting.fixed-assets.show', $asset)
            ->with('success', "Asset {$asset->asset_number} registered. Record the purchase separately (journal entry / expense) — the register only drives depreciation.");
    }

    public function show(FixedAsset $fixedAsset)
    {
        $fixedAsset->load('entries.journalEntry');

        return view('admin.accounting.fixed-assets.show', [
            'asset'    => $fixedAsset,
            'schedule' => $fixedAsset->projectedSchedule(),
        ]);
    }

    public function run(Request $request, DepreciationService $service)
    {
        $data = $request->validate(['up_to' => 'required|date']);

        try {
            [$months, $total] = $service->run(Carbon::parse($data['up_to']), auth()->id());
        } catch (PeriodClosedException $e) {
            return back()->with('error', 'Depreciation stopped: ' . $e->getMessage());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with($months ? 'success' : 'error', $months
            ? "Posted depreciation for {$months} month(s), total " . number_format($total, 2) . '.'
            : 'Nothing to depreciate up to that date.');
    }
}
