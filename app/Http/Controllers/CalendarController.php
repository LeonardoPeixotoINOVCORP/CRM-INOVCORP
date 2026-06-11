<?php

namespace App\Http\Controllers;

use App\Models\CalendarEvent;
use App\Models\Deal;
use App\Models\Entity;
use App\Models\Person;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CalendarController extends Controller
{
    public function index()
    {

        $tenantId = session('tenant_id');

        return Inertia::render('calendar/Index', [
            'entities' => Entity::where('tenant_id', $tenantId)
                ->orderBy('name')
                ->get(['id', 'name']),

            'people' => Person::where('tenant_id', $tenantId)
                ->orderBy('name')
                ->get(['id', 'name']),

            'deals' => Deal::where('tenant_id', $tenantId)
                ->orderBy('title')
                ->get(['id', 'title']),

            'users' => auth()->user()
                ->currentTenant()
                ->users()
                ->orderBy('name')
                ->get(['users.id', 'users.name']),
        ]);
    }

    public function events(Request $request)
    {
        $events = CalendarEvent::with(['owner', 'eventable'])
            ->where('tenant_id', session('tenant_id'))

            ->when(
                $request->filled('owner_id'),
                fn ($q) => $q->where('owner_id', $request->owner_id)
            )

            ->when(
                $request->filled('eventable_type'),
                fn ($q) => $q->where(
                    'eventable_type',
                    match ($request->eventable_type) {
                        'entity' => Entity::class,
                        'person' => Person::class,
                        'deal'   => Deal::class,
                        default  => null,
                    }
                )
            )

            ->when(
                $request->filled('search'),
                fn ($q) => $q->where(
                    'title',
                    'like',
                    '%' . $request->search . '%'
                )
            )

            ->get()

            ->map(fn ($e) => [
                'id'    => $e->id,
                'title' => $e->title,
                'start' => $e->start_at,
                'end'   => $e->end_at,
                'color' => $e->color,
                'allDay' => $e->all_day,
                'extendedProps' => [
                    'description'    => $e->description,
                    'location'       => $e->location,
                    'owner'          => $e->owner?->name,
                    'eventable_type' => $e->eventable_type,
                    'eventable_id'   => $e->eventable_id,
                ],
            ]);

        return response()->json($events);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'          => 'required|string|max:255',
            'description'    => 'nullable|string',
            'start_at'       => 'required|date',
            'end_at'         => 'nullable|date',
            'location'       => 'nullable|string|max:255',
            'color'          => 'nullable|string|max:7',
            'all_day'        => 'boolean',
            'eventable_type' => 'nullable|string',
            'eventable_id'   => 'nullable|integer',
            'owner_id'       => 'required|exists:users,id',
        ]);

        if (!empty($validated['eventable_type'])) {
            $validated['eventable_type'] = match ($validated['eventable_type']) {
                'entity' => Entity::class,
                'person' => Person::class,
                'deal'   => Deal::class,
                default  => null,
            };
        }

        CalendarEvent::create([
            ...$validated,
            'tenant_id' => session('tenant_id'),
        ]);

        return back()->with('sucesso', 'Evento criado.');
    }

    public function update(Request $request, CalendarEvent $event)
    {

        $validated = $request->validate([
            'title'          => 'required|string|max:255',
            'description'    => 'nullable|string',
            'start_at'       => 'required|date',
            'end_at'         => 'nullable|date',
            'location'       => 'nullable|string|max:255',
            'color'          => 'nullable|string|max:7',
            'all_day'        => 'boolean',
            'eventable_type' => 'nullable|string',
            'eventable_id'   => 'nullable|integer',
            'owner_id'       => 'required|exists:users,id',
        ]);

        if (!empty($validated['eventable_type'])) {
            $validated['eventable_type'] = match ($validated['eventable_type']) {
                'entity' => Entity::class,
                'person' => Person::class,
                'deal'   => Deal::class,
                default  => null,
            };
        }

        $event->update($validated);

        return back()->with('sucesso', 'Evento atualizado.');
    }

    public function destroy(CalendarEvent $event)
    {
        $event->delete();
        return back()->with('sucesso', 'Evento removido.');
    }
}