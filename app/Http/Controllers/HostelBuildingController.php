<?php

namespace App\Http\Controllers;

use App\Models\HostelBuilding;
use App\Services\AccountantContextService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HostelBuildingController extends Controller
{
    public function __construct(private AccountantContextService $accountantContext)
    {
    }

    public function index()
    {
        $buildings = HostelBuilding::where('school_id', $this->accountantContext->requireSchoolId())
            ->withCount(['rooms', 'beds'])
            ->withCount(['beds as occupied_beds_count' => fn ($q) => $q->whereIn('hostel_beds.status', ['occupied', 'reserved'])])
            ->orderBy('name')
            ->get();

        return view('HostelPanel.buildings', compact('buildings'));
    }

    public function store(Request $request)
    {
        $schoolId = $this->accountantContext->requireSchoolId();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:16', Rule::unique('hostel_buildings', 'code')->where('school_id', $schoolId)],
            'gender' => ['required', 'in:boys,girls'],
            'floors' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        HostelBuilding::create([
            ...$validated,
            'code' => strtoupper($validated['code']),
            'school_id' => $schoolId,
        ]);

        return redirect()->route('hostel.buildings')->with('status', 'Building added.');
    }
}
