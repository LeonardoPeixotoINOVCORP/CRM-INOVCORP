<?php

namespace App\Http\Controllers;

use App\Models\Entity;
use Illuminate\Http\Request;
use Inertia\Inertia;

class EntityController extends Controller
{
    public function index(Request $request)
    {
        $entities = Entity::with('owner')
            ->when($request->search, fn($q) => $q->where('name', 'like', "%{$request->search}%")
                ->orWhere('vat', 'like', "%{$request->search}%")
                ->orWhere('email', 'like', "%{$request->search}%"))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('entities/Index', [
            'entities' => $entities,
            'filters'  => $request->only(['search', 'status']),
        ]);
    }

    public function create()
    {
        return Inertia::render('entities/Form', [
            'users' => auth()->user()->currentTenant()->users()->orderBy('name')->get(['users.id', 'users.name']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'vat'      => 'nullable|string|max:20',
            'email'    => 'nullable|email|max:255',
            'phone'    => 'nullable|string|max:20',
            'website'  => 'nullable|url|max:255',
            'address'  => 'nullable|string|max:255',
            'city'     => 'nullable|string|max:100',
            'country'  => 'nullable|string|max:100',
            'industry' => 'nullable|string|max:100',
            'status'   => 'required|in:active,inactive,lead',
            'notes'    => 'nullable|string',
            'owner_id' => 'nullable|exists:users,id',
        ]);

        Entity::create($validated);

        return redirect()->route('entities.index')
            ->with('sucesso', 'Entidade criada com sucesso.');
    }

    public function show(Entity $entity)
    {
        return Inertia::render('entities/Show', [
            'entity'     => $entity->load(['owner', 'people', 'deals.stage']),
            'activities' => $entity->activities()->with('owner')->orderByDesc('due_at')->limit(10)->get(),
        ]);
    }

    public function edit(Entity $entity)
    {
        return Inertia::render('entities/Form', [
            'entity' => $entity,
            'users' => auth()->user()->currentTenant()->users()->orderBy('name')->get(['users.id', 'users.name']),
            ]);
    }

    public function update(Request $request, Entity $entity)
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'vat'      => 'nullable|string|max:20',
            'email'    => 'nullable|email|max:255',
            'phone'    => 'nullable|string|max:20',
            'website'  => 'nullable|url|max:255',
            'address'  => 'nullable|string|max:255',
            'city'     => 'nullable|string|max:100',
            'country'  => 'nullable|string|max:100',
            'industry' => 'nullable|string|max:100',
            'status'   => 'required|in:active,inactive,lead',
            'notes'    => 'nullable|string',
            'owner_id' => 'nullable|exists:users,id',
        ]);

        $entity->update($validated);

        return redirect()->route('entities.index')
            ->with('sucesso', 'Entidade atualizada com sucesso.');
    }

    public function destroy(Entity $entity)
    {
        $entity->delete();
        return back()->with('sucesso', 'Entidade removida.');
    }
}