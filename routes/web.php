<?php

use App\Http\Controllers\ConviteController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\TenantController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;
use App\Http\Controllers\EntityController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\DealController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\LeadFormController;
use App\Http\Controllers\AutomationController;
use App\Http\Controllers\ProductStatsController;
use App\Http\Controllers\GestaoAcessos\UtilizadorController;
use App\Http\Controllers\GestaoAcessos\PermissaoController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\AgentController;

Route::inertia('/', 'Welcome', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('home');

// Lead Forms — público
Route::get('f/{slug}', [LeadFormController::class, 'publicForm'])->name('lead-forms.public');
Route::post('f/{slug}', [LeadFormController::class, 'submit'])->name('lead-forms.submit');

/* Sem tenant */
Route::middleware(['auth', 'verified'])->group(function () {

    Route::get('tenants/select', [TenantController::class, 'select'])->name('tenant.select');
    Route::post('tenants/switch/{tenant}', [TenantController::class, 'switch'])->name('tenant.switch');
    Route::get('tenants/create', [TenantController::class, 'create'])->name('tenant.create');
    Route::post('tenants', [TenantController::class, 'store'])->name('tenant.store');

    Route::get('onboarding', [OnboardingController::class, 'index'])->name('onboarding.wizard');
    Route::post('onboarding/passo/{passo}', [OnboardingController::class, 'store'])->name('onboarding.store');
    Route::post('onboarding/voltar', [OnboardingController::class, 'voltar'])->name('onboarding.voltar');
    Route::post('onboarding/concluir', [OnboardingController::class, 'complete'])->name('onboarding.complete');

});

/* Com tenant */
Route::middleware(['auth', 'verified', 'tenant'])->group(function () {

    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');


    /* Convites */
    Route::post('convites', [ConviteController::class, 'store'])->name('convites.store');
    Route::delete('convites/{user}', [ConviteController::class, 'destroy'])->name('convites.destroy');

    /* Notificações */
    Route::post('notificacoes/ler-todas', function () {
        auth()->user()->unreadNotifications->markAsRead();
        return back();
    })->name('notificacoes.lerTodas');

    // Entidades
    Route::resource('entities', EntityController::class)->except(['show']);
    Route::get('entities/{entity}', [EntityController::class, 'show'])->name('entities.show');

    // Pessoas
    Route::resource('people', PersonController::class)->except(['show']);
    Route::get('people/{person}', [PersonController::class, 'show'])->name('people.show');

    // Negócios
    Route::resource('deals', DealController::class)->except(['show']);
    Route::get('deals/{deal}', [DealController::class, 'show'])->name('deals.show');
    Route::patch('deals/{deal}/stage', [DealController::class, 'updateStage'])->name('deals.stage');
    Route::post('deals/{deal}/proposal', [DealController::class, 'sendProposal'])->name('deals.proposal');
    Route::patch('deals/{deal}/followup', [DealController::class, 'followup'])->name('deals.followup');

    // Atividades
    Route::resource('activities', ActivityController::class)->except(['show']);
    Route::patch('/activities/{activity}/complete', [ActivityController::class, 'complete'])->name('activities.complete');

    // Calendário
    Route::get('calendar', [CalendarController::class, 'index'])->name('calendar.index');
    Route::get('calendar/events', [CalendarController::class, 'events'])->name('calendar.events');
    Route::post('calendar', [CalendarController::class, 'store'])->name('calendar.store');
    Route::put('calendar/{event}', [CalendarController::class, 'update'])->name('calendar.update');
    Route::delete('calendar/{event}', [CalendarController::class, 'destroy'])->name('calendar.destroy');

    // Lead Forms
    Route::resource('lead-forms', LeadFormController::class)
        ->parameters(['lead-forms' => 'leadForm']);

    // Automatizações
    Route::resource('automations', AutomationController::class)->except(['show'])
        ->parameters(['automations' => 'automation']);

    // Gestão de Acessos
    Route::prefix('gestao-acessos')->name('gestao-acessos.')->group(function () {
        Route::resource('utilizadores', UtilizadorController::class)
            ->except(['show'])
            ->parameters(['utilizadores' => 'utilizador']);
        Route::resource('permissoes', PermissaoController::class)
            ->except(['show'])
            ->parameters(['permissoes' => 'permissao']);
    });

    // Estatísticas de Produtos
    Route::get('products/stats', [ProductStatsController::class, 'index'])->name('products.stats');
    Route::get('products/stats/exportar', [ProductStatsController::class, 'exportar'])->name('products.exportar');
    Route::get('products/stats/{nome}', [ProductStatsController::class, 'detalhe'])->name('products.detalhe');

    // Logs
    Route::get('logs', [LogController::class, 'index'])->name('logs.index');

    // Chat AI
    Route::get('chat', [ChatController::class, 'index'])->name('chat.index');
    Route::post('chat/message', [ChatController::class, 'message'])->name('chat.message');
    Route::get('chat/suggestions', [ChatController::class, 'suggestions'])->name('chat.suggestions');
    Route::post('/chat/stream', [ChatController::class, 'stream'])->name('chat.stream');

    // Agente AI
    Route::get('agent', [AgentController::class, 'index'])->name('agent.index');
    Route::post('agent/refresh', [AgentController::class, 'refresh'])->name('agent.refresh');
    Route::post('agent/accept', [AgentController::class, 'accept'])->name('agent.accept');
    Route::post('agent/dismiss', [AgentController::class, 'dismiss'])->name('agent.dismiss');

});

require __DIR__ . '/settings.php';