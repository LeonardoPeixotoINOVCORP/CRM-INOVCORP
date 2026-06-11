<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\DealTimeline;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ActivityController extends Controller
{
    public function index(Request $request)
    {
        $activities = Activity::with(['deal', 'entity', 'person', 'owner'])
            ->when($request->filled('status') && $request->status !== 'all',fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('type') && $request->type !== 'all',fn ($q) => $q->where('type', $request->type))
            ->when($request->filled('owner_id'),fn ($q) => $q->where('owner_id', $request->owner_id))
            ->orderBy('due_at')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('activities/Index', [
            'activities' => $activities,
            'filters'    => $request->only(['status', 'type', 'owner_id']),
            'users'      => User::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'type'        => 'required|in:call,email,meeting,task,note,follow_up',
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'deal_id'     => 'nullable|exists:deals,id',
            'entity_id'   => 'nullable|exists:entities,id',
            'person_id'   => 'nullable|exists:people,id',
            'owner_id'    => 'required|exists:users,id',
            'due_at'      => 'nullable|date',
            'status'      => 'required|in:pending,completed,cancelled',
        ]);

        $activity = Activity::create($validated);

        if ($activity->deal_id) {
            DealTimeline::create([
                'deal_id'     => $activity->deal_id,
                'tenant_id'   => session('tenant_id'),
                'type'        => 'activity',
                'title'       => ucfirst($activity->type) . ': ' . $activity->title,
                'description' => $activity->description,
                'user_id'     => auth()->id(),
            ]);

            $activity->deal->update([
                'last_activity_at' => now(),
            ]);
        }

        return back()->with('sucesso', 'Atividade criada com sucesso.');
    }

    public function update(Request $request, Activity $activity)
    {
        $validated = $request->validate([
            'type'        => 'required|in:call,email,meeting,task,note,follow_up',
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'owner_id'    => 'required|exists:users,id',
            'due_at'      => 'nullable|date',
            'status'      => 'required|in:pending,completed,cancelled',
        ]);

        if ($validated['status'] === 'completed' && $activity->status !== 'completed') {
            $validated['completed_at'] = now();
        }

        $activity->update($validated);

        if ($activity->deal_id) {
            $activity->deal->update([
                'last_activity_at' => now(),
            ]);
        }

        return back()->with('sucesso', 'Atividade atualizada.');
    }

    public function destroy(Activity $activity)
    {
        $activity->delete();
        return back()->with('sucesso', 'Atividade removida.');
    }

    public function complete(Activity $activity)
    {
        $activity->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        if ($activity->deal_id) {
            $activity->deal->update([
                'last_activity_at' => now(),
            ]);
        }

        return back()->with('sucesso', 'Atividade concluída.');
    }
}