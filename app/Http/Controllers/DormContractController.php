<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDormContractRequest;
use App\Http\Requests\UpdateDormContractRequest;
use App\Services\DormitoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DormContractController extends Controller
{
    public function __construct(private DormitoryService $service) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Dormitory/Manage', $this->service->managementData(
            'contracts',
            search: $request->query('search', ''),
            archived: $request->boolean('archived'),
        ));
    }

    public function create(): Response
    {
        return Inertia::render('Dormitory/Manage', $this->service->managementData('contracts'));
    }

    public function store(StoreDormContractRequest $request): RedirectResponse
    {
        $this->service->create('contracts', $request->validated());

        return to_route('dormitory.contracts.index')->with('success', 'Contract added successfully.');
    }

    public function edit(int $contract): Response
    {
        return Inertia::render('Dormitory/Manage', $this->service->managementData('contracts', $contract));
    }

    public function update(UpdateDormContractRequest $request, int $contract): RedirectResponse
    {
        $this->service->update('contracts', $contract, $request->validated());

        return to_route('dormitory.contracts.index')->with('success', 'Contract updated successfully.');
    }

    public function archive(int $contract): RedirectResponse
    {
        $this->service->archive('contracts', $contract);

        return to_route('dormitory.contracts.index')->with('success', 'Contract archived successfully.');
    }

    public function restore(int $contract): RedirectResponse
    {
        if (! $this->service->restore('contracts', $contract)) {
            return back()->with('error', 'This active contract cannot be restored because its bed is occupied or archived.');
        }

        return to_route('dormitory.contracts.index', ['archived' => 1])
            ->with('success', 'Contract restored successfully.');
    }
}
