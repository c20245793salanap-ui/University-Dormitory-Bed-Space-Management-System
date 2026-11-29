<?php

namespace App\Http\Controllers;

use App\Models\BedSlot;
use App\Models\DormBuilding;
use App\Models\DormContract;
use App\Models\DormRoom;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

class DormitoryController extends Controller
{
    public function index(): View
    {
        return view('app', [
            'page' => 'home',
            'pageProps' => [
                'page' => 'home',
                'initialData' => json_decode($this->data()->getContent(), true),
            ],
        ]);
    }

    public function rooms(): View
    {
        return view('app', [
            'page' => 'rooms',
            'pageProps' => [
                'page' => 'rooms',
                'role' => auth()->user()?->role,
            ],
        ]);
    }

    public function contracts(): View
    {
        return view('app', [
            'page' => 'contracts',
            'pageProps' => [
                'page' => 'contracts',
                'role' => auth()->user()?->role,
            ],
        ]);
    }

    public function data(): JsonResponse
    {
        $activeBedSlots = BedSlot::query()->whereHas('dormRoom', fn ($query) => $query
            ->where('status', 'active')
            ->whereHas('dormBuilding', fn ($buildingQuery) => $buildingQuery->where('status', 'active')));
        $totalBeds = (clone $activeBedSlots)->count();
        $occupiedBeds = (clone $activeBedSlots)->where('status', 'occupied')->count();
        $availableBeds = (clone $activeBedSlots)->where('status', 'available')->count();
        $occupancyRate = $totalBeds > 0 ? (int) round(($occupiedBeds / $totalBeds) * 100) : 0;
        $buildings = DormBuilding::query()
            ->withCount('dormRooms')
            ->orderBy('name')
            ->get();
        $rooms = DormRoom::query()
            ->with('dormBuilding:id,name,code')
            ->withCount('bedSlots')
            ->withCount([
                'bedSlots as occupied_bed_slots_count' => fn ($query) => $query->where('status', 'occupied'),
                'bedSlots as available_bed_slots_count' => fn ($query) => $query->where('status', 'available'),
            ])
            ->orderBy('dorm_building_id')
            ->orderBy('room_number')
            ->get();

        $rooms->each(function (DormRoom $room): void {
            $room->setAttribute(
                'occupancy_percent',
                $room->bed_slots_count > 0
                    ? (int) round(($room->occupied_bed_slots_count / $room->bed_slots_count) * 100)
                    : 0,
            );
        });

        $recentContracts = DormContract::query()
            ->with('bedSlot.dormRoom.dormBuilding')
            ->whereIn('status', ['active', 'pending'])
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $buildingCount = $buildings->count();
        $roomCount = $rooms->count();
        $activeContractCount = DormContract::query()->where('status', 'active')->count();
        $pendingContractCount = DormContract::query()->where('status', 'pending')->count();

        return response()->json([
            'activeContractCount' => $activeContractCount,
            'availableBeds' => $availableBeds,
            'buildingCount' => $buildingCount,
            'buildings' => $buildings,
            'occupiedBeds' => $occupiedBeds,
            'occupancyRate' => $occupancyRate,
            'pendingContractCount' => $pendingContractCount,
            'recentContracts' => $recentContracts,
            'roomCount' => $roomCount,
            'rooms' => $rooms,
            'totalBeds' => $totalBeds,
            'user' => auth()->user()?->only(['name', 'email', 'role']),
        ]);
    }
}
