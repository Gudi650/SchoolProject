<?php

namespace App\Http\Controllers;

use App\Models\SchoolAsset;
use App\Services\AccountantContextService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SchoolAssetController extends Controller
{
    public function __construct(private AccountantContextService $accountantContext)
    {
    }

    public function index()
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $assets = SchoolAsset::where('school_id', $schoolId)->latest('acquired_at')->limit(100)->get();
        $inUse = $assets->where('status', 'in_use');
        $stats = [
            'count' => $assets->count(),
            'inUse' => $inUse->count(),
            'value' => SchoolAsset::inUseNet($schoolId),
        ];

        return view('AccountantPanel.assets.index', compact('assets', 'stats'));
    }

    public function store(Request $request)
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        SchoolAsset::create([...$this->validated($request), 'school_id' => $schoolId, 'created_by' => Auth::id(), 'updated_by' => Auth::id()]);

        return back()->with('success', 'Asset saved.');
    }

    public function update(Request $request, int $id)
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $row = SchoolAsset::where('school_id', $schoolId)->findOrFail($id);
        $row->update([...$this->validated($request), 'updated_by' => Auth::id()]);

        return back()->with('success', 'Asset updated.');
    }

    public function destroy(int $id)
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        SchoolAsset::where('school_id', $schoolId)->findOrFail($id)->delete();

        return back()->with('success', 'Asset deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|in:'.implode(',', SchoolAsset::CATEGORIES),
            'cost' => 'required|numeric|min:0',
            'useful_life_years' => 'required|integer|min:1|max:100',
            'salvage' => 'nullable|numeric|min:0',
            'acquired_at' => 'required|date',
            'location' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
            'status' => 'required|in:in_use,disposed',
        ]);
        $data['salvage'] = $data['salvage'] ?? 0;

        return $data;
    }
}
