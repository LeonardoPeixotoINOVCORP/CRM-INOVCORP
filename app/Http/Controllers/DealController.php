<?php

namespace App\Http\Controllers;

use App\Models\Deal;
use App\Models\DealFile;
use App\Models\DealStage;
use App\Models\DealTimeline;
use App\Models\Entity;
use App\Models\Person;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class DealController extends Controller
{
    public function index(Request $request)
    {
        $stages = DealStage::where('ativo', true)
            ->orderBy('order')
            ->with(['deals' => function ($q) use ($request) {
                $q->with(['entity', 'person', 'owner'])
                    ->when($request->owner_id, fn($q) => $q->where('owner_id', $request->owner_id))
                    ->when($request->search, fn($q) => $q->where('title', 'like', "%{$request->search}%"))
                    ->orderByDesc('updated_at');
            }])
            ->get();

        return Inertia::render('deals/Index', [
            'stages'  => $stages,
            'filters' => $request->only(['search', 'owner_id']),
            'users' => auth()->user()->currentTenant()->users()->orderBy('name')->get(['users.id', 'users.name']),
        ]);
    }

    public function create()
    {
        return Inertia::render('deals/Form', [
            'stages'   => DealStage::where('ativo', true)->orderBy('order')->get(['id', 'name', 'color']),
            'entities' => Entity::orderBy('name')->get(['id', 'name']),
            'people'   => Person::orderBy('name')->get(['id', 'name', 'entity_id']),
            'users' => auth()->user()->currentTenant()->users()->orderBy('name')->get(['users.id', 'users.name']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'               => 'required|string|max:255',
            'entity_id'           => 'nullable|exists:entities,id',
            'person_id'           => 'nullable|exists:people,id',
            'stage_id'            => 'required|exists:deal_stages,id',
            'owner_id'            => 'nullable|exists:users,id',
            'value'               => 'nullable|numeric|min:0',
            'probability'         => 'nullable|integer|min:0|max:100',
            'expected_close_date' => 'nullable|date',
            'notes'               => 'nullable|string',
        ]);

        $deal = Deal::create($validated);

        DealTimeline::create([
            'deal_id'     => $deal->id,
            'tenant_id'   => session('tenant_id'),
            'type'        => 'stage_change',
            'title'       => 'Negócio criado',
            'description' => "Negócio criado na fase: {$deal->stage->name}",
            'user_id'     => auth()->id(),
        ]);

        return redirect()->route('deals.show', $deal->id)
            ->with('sucesso', 'Negócio criado com sucesso.');
    }

    public function show(Deal $deal)
    {
        return Inertia::render('deals/Show', [
            'deal'     => $deal->load([
                'entity', 'person', 'stage', 'owner',
                'products', 'files.uploader',
                'activities.owner',
                'timeline.user',
                'followUps',
            ]),
            'stages'   => DealStage::where('ativo', true)->orderBy('order')->get(['id', 'name', 'color']),
            'users'    => User::orderBy('name')->get(['id', 'name']),
            'entities' => Entity::orderBy('name')->get(['id', 'name']),
            'people'   => Person::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function edit(Deal $deal)
    {
        return Inertia::render('deals/Form', [
            'deal'     => $deal,
            'stages'   => DealStage::where('ativo', true)->orderBy('order')->get(['id', 'name', 'color']),
            'entities' => Entity::orderBy('name')->get(['id', 'name']),
            'people'   => Person::orderBy('name')->get(['id', 'name', 'entity_id']),
            'users' => auth()->user()->currentTenant()->users()->orderBy('name')->get(['users.id', 'users.name']),
        ]);
    }

    public function update(Request $request, Deal $deal)
    {
        $validated = $request->validate([
            'title'               => 'required|string|max:255',
            'entity_id'           => 'nullable|exists:entities,id',
            'person_id'           => 'nullable|exists:people,id',
            'stage_id'            => 'required|exists:deal_stages,id',
            'owner_id'            => 'nullable|exists:users,id',
            'value'               => 'nullable|numeric|min:0',
            'probability'         => 'nullable|integer|min:0|max:100',
            'expected_close_date' => 'nullable|date',
            'notes'               => 'nullable|string',
        ]);

        $stageAnterior = $deal->stage_id;
        $deal->update($validated);

        if ($stageAnterior !== $deal->stage_id) {
            DealTimeline::create([
                'deal_id'     => $deal->id,
                'tenant_id'   => session('tenant_id'),
                'type'        => 'stage_change',
                'title'       => 'Fase alterada',
                'description' => "Movido para: {$deal->stage->name}",
                'user_id'     => auth()->id(),
            ]);

            // Ativa follow-up automático se entrou em Follow Up
            if ($deal->stage->name === 'Follow Up') {
                $deal->update([
                    'follow_up_status'  => 'active',
                    'next_follow_up_at' => now()->addDays(2),
                ]);
            }
        }

        return redirect()->route('deals.show', $deal->id)
            ->with('sucesso', 'Negócio atualizado.');
    }

    public function updateStage(Request $request, Deal $deal)
    {
        $request->validate(['stage_id' => 'required|exists:deal_stages,id']);

        $stageAnterior = $deal->stage->name;
        $deal->update(['stage_id' => $request->stage_id]);
        $deal->load('stage');

        DealTimeline::create([
            'deal_id'     => $deal->id,
            'tenant_id'   => session('tenant_id'),
            'type'        => 'stage_change',
            'title'       => 'Fase alterada',
            'description' => "{$stageAnterior} → {$deal->stage->name}",
            'user_id'     => auth()->id(),
        ]);

        if ($deal->stage->name === 'Follow Up' && $deal->follow_up_status === 'none') {
            $deal->update([
                'follow_up_status'  => 'active',
                'next_follow_up_at' => now()->addDays(2),
            ]);
        }

        return back()->with('sucesso', 'Fase atualizada.');
    }

    public function sendProposal(Request $request, Deal $deal)
    {
        $request->validate([
            'file'    => 'nullable|file|max:20480',
            'subject' => 'required|string|max:255',
            'body'    => 'required|string',
            'to'      => 'required|email',
        ]);

        $filePath = null;

        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store("deals/{$deal->id}/proposals", 'local');

            DealFile::create([
                'deal_id'     => $deal->id,
                'tenant_id'   => session('tenant_id'),
                'name'        => $request->file('file')->getClientOriginalName(),
                'path'        => $filePath,
                'mime_type'   => $request->file('file')->getMimeType(),
                'size'        => $request->file('file')->getSize(),
                'is_proposal' => true,
                'uploaded_by' => auth()->id(),
            ]);

            $deal->update(['proposal_file' => $filePath]);
        }

        Mail::send([], [], function ($message) use ($request, $deal, $filePath) {
            $message->to($request->to)
                ->subject($request->subject)
                ->text($request->body);

            if ($filePath) {
                $message->attach(Storage::disk('local')->path($filePath));
            }
        });

        $deal->update(['proposal_sent_at' => now()]);

        DealTimeline::create([
            'deal_id'     => $deal->id,
            'tenant_id'   => session('tenant_id'),
            'type'        => 'proposal_sent',
            'title'       => 'Proposta enviada',
            'description' => "Email enviado para {$request->to}",
            'metadata'    => ['subject' => $request->subject, 'to' => $request->to],
            'user_id'     => auth()->id(),
        ]);

        return back()->with('sucesso', 'Proposta enviada com sucesso.');
    }

    public function destroy(Deal $deal)
    {
        $deal->delete();
        return redirect()->route('deals.index')->with('sucesso', 'Negócio removido.');
    }

    public function followup(Request $request, Deal $deal)
    {
        $action = $request->input('action');

        match($action) {
            'pause'  => $deal->update(['follow_up_status' => 'paused']),
            'resume' => $deal->update([
                'follow_up_status'  => 'active',
                'next_follow_up_at' => now()->addDays(2),
            ]),
            'stop'   => $deal->update([
                'follow_up_status'  => 'stopped',
                'next_follow_up_at' => null,
            ]),
            default  => null,
        };

        DealTimeline::create([
            'deal_id'   => $deal->id,
            'tenant_id' => $deal->tenant_id,
            'type'      => 'activity',
            'title'     => 'Follow-up ' . match($action) {
                'pause'  => 'pausado',
                'resume' => 'retomado',
                'stop'   => 'parado',
                default  => $action,
            },
            'user_id' => auth()->id(),
        ]);

        return back()->with('sucesso', 'Follow-up atualizado.');
    }
}