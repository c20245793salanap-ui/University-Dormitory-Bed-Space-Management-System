<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDormRoomRequest;
use App\Http\Requests\UpdateDormRoomRequest;
use App\Services\DormitoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DormRoomController extends Controller
{
    public function __construct(private DormitoryService $service) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Dormitory/Manage', $this->service->managementData(
            'rooms',
            search: $request->query('search', ''),
            archived: $request->boolean('archived'),
        ));
    }

    public function create(): Response
    {
        return Inertia::render('Dormitory/Manage', $this->service->managementData('rooms'));
    }

    public function store(StoreDormRoomRequest $request): RedirectResponse
    {
        $this->service->create('rooms', $request->validated());

        return to_route('dormitory.rooms.index')->with('success', 'Room added successfully.');
    }

    public function edit(int $room): Response
    {
        return Inertia::render('Dormitory/Manage', $this->service->managementData('rooms', $room));
    }

    public function update(UpdateDormRoomRequest $request, int $room): RedirectResponse
    {
        $this->service->update('rooms', $room, $request->validated());

        return to_route('dormitory.rooms.index')->with('success', 'Room updated successfully.');
    }

    public function archive(int $room): RedirectResponse
    {
        if (! $this->service->archive('rooms', $room)) {
            return back()->with('error', 'Archive its active contracts and free its occupied beds before archiving this room.');
        }

        return to_route('dormitory.rooms.index')->with('success', 'Room archived successfully.');
    }

    public function restore(int $room): RedirectResponse
    {
        $this->service->restore('rooms', $room);

        return to_route('dormitory.rooms.index', ['archived' => 1])
            ->with('success', 'Room restored successfully.');
    }
}
