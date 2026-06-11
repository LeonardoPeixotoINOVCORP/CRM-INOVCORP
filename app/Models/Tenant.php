<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenant extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'nome', 'slug', 'owner_id',
        'logotipo', 'nif', 'morada', 'codigo_postal',
        'localidade', 'email', 'telefone', 'website',
        'checklist', 'onboarding_completo',
    ];

    protected $casts = [
        'checklist'            => 'array',
        'onboarding_completo'  => 'boolean',
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'tenant_users')
            ->withPivot('role', 'ativo')
            ->withTimestamps();
    }

    public function checklistCompleta(): array
    {
        return [
            'empresa'    => !empty($this->nome) && !empty($this->nif),
            'entidade'   => \App\Models\Entity::count() > 0,
            'negocio'    => \App\Models\Deal::count() > 0,
            'utilizador' => $this->users()->count() > 1,
            'atividade'  => \App\Models\Activity::count() > 0,
        ];
    }

    public function percentagemChecklist(): int
    {
        $items = $this->checklistCompleta();
        $completos = count(array_filter($items));
        return (int) round(($completos / count($items)) * 100);
    }
}