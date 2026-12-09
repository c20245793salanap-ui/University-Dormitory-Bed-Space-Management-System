<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBedSlotRequest;
use App\Http\Requests\UpdateBedSlotRequest;
use App\Services\DormitoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BedSlotController extends Controller
{
    public function __construct(private DormitoryService $service) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Dormitory/Manage', $this->service->managementData(
            'bed-slots',
            search: $request->query('search', ''),
            archived: $request->boolean('archived'),
        ));
    }

    public function create(): Response
    {
        return Inertia::render('Dormitory/Manage', $this->service->managementData('bed-slots'));
    }

    public function store(StoreBedSlotRequest $request): RedirectResponse
    {
        $this->service->create('bed-slots', $request->validated());

        return to_route('dormitory.bed-slots.index')->with('success', 'Bed slot added successfully.');
    }

    public function edit(int $bedSlot): Response
    {
        return Inertia::render('Dormitory/Manage', $this->service->managementData('bed-slots', $bedSlot));
    }

    public function update(UpdateBedSlotRequest $request, int $bedSlot): RedirectResponse
    {
        $this->service->update('bed-slots', $bedSlot, $request->validated());

        return to_route('dormitory.bed-slots.index')->with('success', 'Bed slot updated successfully.');
    }

    public function archive(int $bedSlot): RedirectResponse
    {
        if (! $this->service->archive('bed-slots', $bedSlot)) {
            return back()->with('error', 'Archive its active contracts and make sure the bed is vacant before archiving it.');
        }

        return to_route('dormitory.bed-slots.index')->with('success', 'Bed slot archived successfully.');
    }

    public function restore(int $bedSlot): RedirectResponse
    {
        $this->service->restore('bed-slots', $bedSlot);

        return to_route('dormitory.bed-slots.index', ['archived' => 1])
            ->with('success', 'Bed slot restored successfully.');
    }
}
