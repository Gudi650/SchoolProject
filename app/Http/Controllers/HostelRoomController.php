<?php

namespace App\Http\Controllers;

use App\Models\HostelBed;
use App\Models\HostelBuilding;
use App\Models\HostelRoom;
use App\Services\AccountantContextService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class HostelRoomController extends Controller
{
    public function __construct(private AccountantContextService $accountantContext)
    {
    }

    public function index(Request $request)
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $buildings = HostelBuilding::where('school_id', $schoolId)->orderBy('name')->get();
        $filter = $request->string('building')->toString();

        $rooms = HostelRoom::with('building')
            ->withCount(['beds as occupied_beds_count' => fn ($q) => $q->whereIn('status', ['occupied', 'reserved'])])
            ->where('school_id', $schoolId)
            ->when($filter !== '', fn ($q) => $q->whereHas('building', fn ($b) => $b->where('code', $filter)))
            ->orderBy('room_number')
            ->get();

        return view('HostelPanel.rooms', compact('rooms', 'buildings', 'filter'));
    }

    public function show(HostelRoom $room)
    {
        abort_unless($room->school_id === $this->accountantContext->requireSchoolId(), 404);
        $room->load(['building', 'beds' => fn ($q) => $q->with('allocation.student')->orderBy('bed_number')]);

        return view('HostelPanel.room-show', compact('room'));
    }

    public function store(Request $request)
    {
        $schoolId = $this->accountantContext->requireSchoolId();

        $validated = $request->validate([
            'hostel_building_id' => ['required', Rule::exists('hostel_buildings', 'id')->where('school_id', $schoolId)],
            'room_number' => ['required', 'string', 'max:32'],
            'floor' => ['required', 'integer', 'min:1', 'max:20'],
            'capacity' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        $building = HostelBuilding::where('school_id', $schoolId)->findOrFail($validated['hostel_building_id']);

        if ($validated['floor'] > $building->floors) {
            return back()->withErrors(['floor' => 'Floor cannot exceed the building floors.'])->withInput();
        }

        $exists = HostelRoom::where('hostel_building_id', $building->id)
            ->where('room_number', $validated['room_number'])
            ->exists();

        if ($exists) {
            return back()->withErrors(['room_number' => 'That room number already exists in this building.'])->withInput();
        }

        DB::transaction(function () use ($validated, $schoolId, $building) {
            $room = HostelRoom::create([
                'school_id' => $schoolId,
                'hostel_building_id' => $building->id,
                'room_number' => $validated['room_number'],
                'floor' => $validated['floor'],
                'capacity' => $validated['capacity'],
                'status' => 'vacant',
            ]);

            for ($i = 1; $i <= $validated['capacity']; $i++) {
                HostelBed::create([
                    'hostel_room_id' => $room->id,
                    'bed_number' => $i,
                    'status' => 'vacant',
                ]);
            }
        });

        return redirect()->route('hostel.rooms')->with('status', 'Room added.');
    }
}
