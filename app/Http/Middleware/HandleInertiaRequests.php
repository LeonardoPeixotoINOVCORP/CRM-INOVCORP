<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $user   = $request->user();
        $tenant = $user?->currentTenant();

        $tenants = $user?->tenants()
            ->wherePivot('ativo', true)
            ->get(['tenants.id', 'tenants.nome', 'tenants.slug']);

        return array_merge(parent::share($request), [
            'auth' => [
                'user'           => $user,
                'permissions'    => $user?->getAllPermissions()->pluck('name')->toArray() ?? [],
                'roles'          => $user?->getRoleNames()->toArray() ?? [],
            ],
            'tenants' => $tenants ?? [],
            'tenant'  => fn () => $tenant,
            'flash'   => [
                'sucesso' => fn () => session('sucesso'),
                'erro'    => fn () => session('erro'),
            ],
            'ziggy' => fn () => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ],
            'notificacoes' => function () use ($user) {
                if (!$user) { return []; }
                return $user->unreadNotifications()
                    ->latest()
                    ->take(5)
                    ->get()
                    ->map(fn($n) => [
                        'id'        => $n->id,
                        'tipo'      => $n->data['tipo'] ?? 'geral',
                        'mensagem'  => match($n->data['tipo'] ?? '') {
                            'trial_ending' => "Trial de {$n->data['tenant_nome']} termina em {$n->data['dias_restantes']} dias",
                            default        => $n->data['mensagem'] ?? '',
                        },
                        'created_at' => $n->created_at,
                    ]);
            },
        ]);
    }
}