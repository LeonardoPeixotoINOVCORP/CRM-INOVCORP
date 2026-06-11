<?php

namespace App\Http\Controllers;

use App\Models\Deal;
use App\Models\DealStage;
use App\Models\DealTimeline;
use App\Models\Entity;
use App\Models\LeadForm;
use App\Models\LeadFormSubmission;
use App\Models\Person;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Illuminate\Support\Facades\Http;

class LeadFormController extends Controller
{
    public function index()
    {
        return Inertia::render('lead-forms/Index', [
            'forms' => LeadForm::withCount('submissions')->orderByDesc('created_at')->paginate(20),
        ]);
    }

    public function create()
    {
        return Inertia::render('lead-forms/Form', [
            'stages' => DealStage::where('ativo', true)->orderBy('order')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'             => 'required|string|max:255',
            'fields'           => 'required|array|min:1',
            'success_message'  => 'nullable|string',
            'default_stage_id' => 'nullable|exists:deal_stages,id',
            'ativo'            => 'boolean',
        ]);

        $slug = Str::slug($request->name);
        $base = $slug;
        $i    = 1;
        while (LeadForm::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        LeadForm::create([
            'name'             => $request->name,
            'slug'             => $slug,
            'fields'           => $request->fields,
            'success_message'  => $request->success_message ?? 'Obrigado! Entraremos em contacto em breve.',
            'default_stage_id' => $request->default_stage_id,
            'ativo'            => $request->boolean('ativo', true),
        ]);

        return redirect()->route('lead-forms.index')
            ->with('sucesso', 'Formulário criado com sucesso.');
    }

    public function show(LeadForm $leadForm)
    {
        return Inertia::render('lead-forms/Show', [
            'form'        => $leadForm->load('defaultStage'),
            'submissions' => LeadFormSubmission::where('lead_form_id', $leadForm->id)
                ->with('deal')
                ->orderByDesc('created_at')
                ->paginate(20),
        ]);
    }

    public function edit(LeadForm $leadForm)
    {
        return Inertia::render('lead-forms/Form', [
            'form'   => $leadForm,
            'stages' => DealStage::where('ativo', true)->orderBy('order')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, LeadForm $leadForm)
    {
        $request->validate([
            'name'             => 'required|string|max:255',
            'fields'           => 'required|array|min:1',
            'success_message'  => 'nullable|string',
            'default_stage_id' => 'nullable|exists:deal_stages,id',
            'ativo'            => 'boolean',
        ]);

        $leadForm->update($request->only([
            'name', 'fields', 'success_message', 'default_stage_id', 'ativo',
        ]));

        return redirect()->route('lead-forms.index')
            ->with('sucesso', 'Formulário atualizado.');
    }

    public function destroy(LeadForm $leadForm)
    {
        $leadForm->delete();
        return back()->with('sucesso', 'Formulário removido.');
    }

    // Submissão pública — sem autenticação
    public function submit(Request $request, string $slug)
    {

        $request->validate([
            'turnstile_token' => 'required',
        ]);

        $response = Http::asForm()->post(
            'https://challenges.cloudflare.com/turnstile/v0/siteverify',
            [
                'secret'   => config('services.turnstile.secret'),
                'response' => $request->turnstile_token,
                'remoteip' => $request->ip(),
            ]
        );

        if (!($response->json()['success'] ?? false)) {
            return response()->json([
                'success' => false,
                'message' => 'Validação anti-spam falhou.',
            ], 422);
        }

        $form = LeadForm::where('slug', $slug)->where('ativo', true)->firstOrFail();

        // Valida campos obrigatórios
        $rules = [];
        foreach ($form->fields as $field) {
            if ($field['required'] ?? false) {
                $rules[$field['name']] = 'required';
            }
        }

        $validated = $request->validate($rules);

        // Define tenant na sessão
        session(['tenant_id' => $form->tenant_id]);

        // Cria entidade se houver company
        $entityId = null;
        if (!empty($validated['company'])) {
            $entity   = Entity::create([
                            'tenant_id' => $form->tenant_id,
                            'name' => $validated['company'],
                            'status' => 'lead',
                        ]);
            $entityId = $entity->id;
        }

        // Cria pessoa se houver nome e email
        $personId = null;
        if (!empty($validated['name'])) {
            $person = Person::create([
                'tenant_id' => $form->tenant_id,
                'name'      => $validated['name'],
                'email'     => $validated['email'] ?? null,
                'phone'     => $validated['phone'] ?? null,
                'entity_id' => $entityId,
                'status'    => 'active',
            ]);
            $personId = $person->id;
        }

        // Cria negócio
        $stage = $form->defaultStage
            ?? DealStage::where('tenant_id', $form->tenant_id)->orderBy('order')->first();

        $deal = Deal::create([
            'tenant_id' => $form->tenant_id,
            'title'     => "Lead: " . ($validated['name'] ?? $validated['company'] ?? 'Sem nome'),
            'entity_id' => $entityId,
            'person_id' => $personId,
            'stage_id'  => $stage->id,
            'value'     => 0,
        ]);

        DealTimeline::create([
            'deal_id'     => $deal->id,
            'tenant_id'   => $form->tenant_id,
            'type'        => 'activity',
            'title'       => 'Lead criada via formulário',
            'description' => "Formulário: {$form->name} | IP: {$request->ip()}",
        ]);

        // Regista submissão
        LeadFormSubmission::create([
            'lead_form_id' => $form->id,
            'tenant_id'    => $form->tenant_id,
            'deal_id'      => $deal->id,
            'data'         => $request->all(),
            'ip'           => $request->ip(),
            'source'       => $request->header('referer'),
        ]);

        return response()->json([
            'success' => true,
            'message' => $form->success_message,
        ]);
    }

    public function publicForm(string $slug)
    {
        $form = LeadForm::where('slug', $slug)->where('ativo', true)->firstOrFail();
        return Inertia::render('lead-forms/Public', [
            'form' => $form,
        ]);
    }
}