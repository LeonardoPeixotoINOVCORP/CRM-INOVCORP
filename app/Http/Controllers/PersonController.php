<?php

namespace App\Http\Controllers;

use App\Models\Entity;
use App\Models\Person;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PersonController extends Controller
{
    public function index(Request $request)
    {
        $people = Person::with(['entity', 'owner'])
            ->when($request->search, fn($q) => $q->where('name', 'like', "%{$request->search}%")
                ->orWhere('email', 'like', "%{$request->search}%"))
            ->when($request->entity_id, fn($q) => $q->where('entity_id', $request->entity_id))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('people/Index', [
            'people'   => $people,
            'filters'  => $request->only(['search', 'entity_id']),
            'entities' => Entity::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create()
    {
        return Inertia::render('people/Form', [
            'entities' => Entity::orderBy('name')->get(['id', 'name']),
            'users' => auth()->user()->currentTenant()->users()->orderBy('name')->get(['users.id', 'users.name']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'entity_id' => 'nullable|exists:entities,id',
            'name'      => 'required|string|max:255',
            'email'     => 'nullable|email|max:255',
            'phone'     => 'nullable|string|max:20',
            'mobile'    => 'nullable|string|max:20',
            'position'  => 'nullable|string|max:100',
            'notes'     => 'nullable|string',
            'status'    => 'required|in:active,inactive',
            'owner_id'  => 'nullable|exists:users,id',
        ]);

        Person::create($validated);

        return redirect()->route('people.index')
            ->with('sucesso', 'Pessoa criada com sucesso.');
    }

    public function show(Person $person)
    {
        return Inertia::render('people/Show', [
            'person'     => $person->load(['entity', 'owner', 'deals.stage']),
            'activities' => $person->activities()->with('owner')->orderByDesc('due_at')->limit(10)->get(),
        ]);
    }

    public function edit(Person $person)
    {
        return Inertia::render('people/Form', [
            'person'   => $person,
            'entities' => Entity::orderBy('name')->get(['id', 'name']),
            'users' => auth()->user()->currentTenant()->users()->orderBy('name')->get(['users.id', 'users.name']),
        ]);
    }

    public function update(Request $request, Person $person)
    {
        $validated = $request->validate([
            'entity_id' => 'nullable|exists:entities,id',
            'name'      => 'required|string|max:255',
            'email'     => 'nullable|email|max:255',
            'phone'     => 'nullable|string|max:20',
            'mobile'    => 'nullable|string|max:20',
            'position'  => 'nullable|string|max:100',
            'notes'     => 'nullable|string',
            'status'    => 'required|in:active,inactive',
            'owner_id'  => 'nullable|exists:users,id',
        ]);

        $person->update($validated);

        return redirect()->route('people.index')
            ->with('sucesso', 'Pessoa atualizada com sucesso.');
    }

    public function destroy(Person $person)
    {
        $person->delete();
        return back()->with('sucesso', 'Pessoa removida.');
    }
}