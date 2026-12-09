<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDormBuildingRequest;
use App\Http\Requests\UpdateDormBuildingRequest;
use App\Services\DormitoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DormBuildingController extends Controller
{
    public function __construct(private DormitoryService $service) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Dormitory/Manage', $this->service->managementData(
            'buildings',
            search: $request->query('search', ''),
            archived: $request->boolean('archived'),
        ));
    }

    public function create(): Response
    {
        return Inertia::render('Dormitory/Manage', $this->service->managementData('buildings'));
    }

    public function store(StoreDormBuildingRequest $request): RedirectResponse
    {
        $this->service->create('buildings', $request->validated());

        return to_route('dormitory.buildings.index')->with('success', 'Building added successfully.');
    }

    public function edit(int $building): Response
    {
        return Inertia::render('Dormitory/Manage', $this->service->managementData('buildings', $building));
    }

    public function update(UpdateDormBuildingRequest $request, int $building): RedirectResponse
    {
        $this->service->update('buildings', $building, $request->validated());

        return to_route('dormitory.buildings.index')->with('success', 'Building updated successfully.');
    }

    public function archive(int $building): RedirectResponse
    {
        if (! $this->service->archive('buildings', $building)) {
            return back()->with('error', 'Archive its active contracts and free its occupied beds before archiving this building.');
        }

        return to_route('dormitory.buildings.index')->with('success', 'Building archived successfully.');
    }

    public function restore(int $building): RedirectResponse
    {
        $this->service->restore('buildings', $building);

        return to_route('dormitory.buildings.index', ['archived' => 1])
            ->with('success', 'Building restored successfully.');
    }
}
