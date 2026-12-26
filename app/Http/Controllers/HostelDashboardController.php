<?php

namespace App\Http\Controllers;

use App\Models\HostelAllocation;
use App\Models\HostelBed;
use App\Models\HostelBuilding;
use App\Models\HostelRoom;
use App\Models\HostelVisitor;
use App\Services\AccountantContextService;

class HostelDashboardController extends Controller
{
    public function __construct(private AccountantContextService $accountantContext)
    {
    }

    public function index()
    {
        $schoolId = $this->accountantContext->requireSchoolId();

        $buildings = HostelBuilding::where('school_id', $schoolId)
            ->withCount(['rooms', 'beds'])
            ->withCount(['beds as occupied_beds_count' => fn ($q) => $q->whereIn('hostel_beds.status', ['occupied', 'reserved'])])
            ->orderBy('name')
            ->get();

        $bedsQuery = HostelBed::whereHas('room', fn ($q) => $q->where('school_id', $schoolId));
        $totalBeds = (clone $bedsQuery)->count();
        $takenBeds = (clone $bedsQuery)->whereIn('status', ['occupied', 'reserved'])->count();
        $vacantBeds = (clone $bedsQuery)->where('status', 'vacant')->count();
        $occupancy = $totalBeds > 0 ? (int) round($takenBeds / $totalBeds * 100) : 0;

        $residents = HostelAllocation::where('school_id', $schoolId)
            ->whereIn('status', ['reserved', 'checked_in'])
            ->count();
        $reserved = HostelAllocation::where('school_id', $schoolId)
            ->where('status', 'reserved')
            ->count();
        $visitorsOnSite = HostelVisitor::where('school_id', $schoolId)
            ->whereDate('checked_in_at', today())
            ->whereNull('checked_out_at')
            ->count();

        $fullRooms = HostelRoom::with('building')
            ->withCount(['beds as occupied_beds_count' => fn ($q) => $q->whereIn('status', ['occupied', 'reserved'])])
            ->where('school_id', $schoolId)
            ->where('status', '!=', 'maintenance')
            ->get()
            ->filter(fn ($room) => $room->capacity > 0 && (int) $room->occupied_beds_count === (int) $room->capacity)
            ->values();

        $recentAllocations = HostelAllocation::with(['student', 'bed.room.building'])
            ->where('school_id', $schoolId)
            ->where('status', '!=', 'checked_out')
            ->latest('allocated_at')
            ->limit(6)
            ->get();

        return view('HostelPanel.dashboard', compact(
            'buildings',
            'totalBeds',
            'takenBeds',
            'vacantBeds',
            'occupancy',
            'residents',
            'reserved',
            'visitorsOnSite',
            'fullRooms',
            'recentAllocations',
        ));
    }
}
