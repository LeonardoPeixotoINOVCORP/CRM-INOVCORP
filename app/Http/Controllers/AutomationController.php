<?php

namespace App\Http\Controllers;

use App\Models\AutomationRule;
use App\Models\DealStage;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AutomationController extends Controller
{
    public function index()
    {
        return Inertia::render('automations/Index', [
            'rules' => AutomationRule::orderByDesc('created_at')->paginate(20),
        ]);
    }

    public function create()
    {
        return Inertia::render('automations/Form', [
            'stages' => DealStage::where('ativo', true)->orderBy('order')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'          => 'required|string|max:255',
            'trigger'       => 'required|in:no_activity,stage_change,deal_created',
            'trigger_days'  => 'nullable|integer|min:1',
            'action'        => 'required|in:create_activity,send_notification',
            'action_config' => 'nullable|array',
            'ativo'         => 'boolean',
        ]);

        AutomationRule::create($request->all());

        return redirect()->route('automations.index')
            ->with('sucesso', 'Automatização criada com sucesso.');
    }

    public function edit(AutomationRule $automation)
    {
        return Inertia::render('automations/Form', [
            'rule'   => $automation,
            'stages' => DealStage::where('ativo', true)->orderBy('order')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, AutomationRule $automation)
    {
        $request->validate([
            'name'          => 'required|string|max:255',
            'trigger'       => 'required|in:no_activity,stage_change,deal_created',
            'trigger_days'  => 'nullable|integer|min:1',
            'action'        => 'required|in:create_activity,send_notification',
            'action_config' => 'nullable|array',
            'ativo'         => 'boolean',
        ]);

        $automation->update($request->all());

        return redirect()->route('automations.index')
            ->with('sucesso', 'Automatização atualizada.');
    }

    public function destroy(AutomationRule $automation)
    {
        $automation->delete();
        return back()->with('sucesso', 'Automatização removida.');
    }
}