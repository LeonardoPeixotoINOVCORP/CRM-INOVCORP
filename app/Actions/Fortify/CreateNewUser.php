<?php

namespace App\Actions\Fortify;

use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantSetupService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    public function create(array $input): User
    {
        Validator::make($input, [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ])->validate();

        $user = User::create([
            'name'     => $input['name'],
            'email'    => $input['email'],
            'password' => Hash::make($input['password']),
        ]);

        $slug     = Str::slug($input['name']);
        $original = $slug;
        $counter  = 1;

        while (Tenant::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $original . '-' . $counter++;
        }

        $tenant = Tenant::create([
            'nome'                => $input['name'],
            'slug'                => $slug,
            'owner_id'            => $user->id,
        ]);

        $tenant->users()->attach($user->id, [
            'role'  => 'owner',
            'ativo' => true,
        ]);

        (new TenantSetupService())->setup($tenant, $user);

        session(['tenant_id' => $tenant->id]);

        return $user;
    }
}