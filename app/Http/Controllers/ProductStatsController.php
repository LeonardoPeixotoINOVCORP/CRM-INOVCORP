<?php

namespace App\Http\Controllers;

use App\Models\Deal;
use App\Models\DealProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ProductStatsController extends Controller
{
    public function index(Request $request)
    {
        $query = DealProduct::query()
            ->join('deals', 'deal_products.deal_id', '=', 'deals.id')
            ->join('deal_stages', 'deals.stage_id', '=', 'deal_stages.id')
            ->whereNull('deals.deleted_at')
            ->where('deal_products.tenant_id', session('tenant_id'))
            ->select(
                'deal_products.name',
                'deal_products.reference',
                DB::raw('SUM(deal_products.quantity) as total_quantity'),
                DB::raw('SUM(deal_products.total) as total_value'),
                DB::raw('COUNT(DISTINCT deal_products.deal_id) as deal_count'),
            )
            ->groupBy('deal_products.name', 'deal_products.reference');

        // Filtros
        if ($request->date_from) {
            $query->where('deals.created_at', '>=', $request->date_from);
        }

        if ($request->date_to) {
            $query->where('deals.created_at', '<=', $request->date_to);
        }

        if ($request->stage_status) {
            match($request->stage_status) {
                'won'    => $query->where('deal_stages.is_won', true),
                'lost'   => $query->where('deal_stages.is_lost', true),
                'open'   => $query->where('deal_stages.is_won', false)->where('deal_stages.is_lost', false),
                default  => null,
            };
        }

        if ($request->owner_id) {
            $query->where('deals.owner_id', $request->owner_id);
        }

        $produtos = $query->orderByDesc('total_value')->paginate(20)->withQueryString();

        // Totais gerais
        $totais = DealProduct::join('deals', 'deal_products.deal_id', '=', 'deals.id')
            ->whereNull('deals.deleted_at')
            ->where('deal_products.tenant_id', session('tenant_id'))
            ->select(
                DB::raw('SUM(deal_products.quantity) as total_quantity'),
                DB::raw('SUM(deal_products.total) as total_value'),
                DB::raw('COUNT(DISTINCT deal_products.name) as total_products'),
            )
            ->first();

        return Inertia::render('products/Stats', [
            'produtos' => $produtos,
            'totais'   => $totais,
            'filters'  => $request->only(['date_from', 'date_to', 'stage_status', 'owner_id']),
            'users'    => \App\Models\User::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function detalhe(Request $request, string $nome)
    {
        $negocios = Deal::whereHas('products', fn($q) => $q->where('name', $nome))
            ->with(['products' => fn($q) => $q->where('name', $nome), 'stage', 'entity', 'owner'])
            ->orderByDesc('created_at')
            ->paginate(20);

        return Inertia::render('products/Detalhe', [
            'nome'     => $nome,
            'negocios' => $negocios,
        ]);
    }

    public function exportar(Request $request)
    {
        $produtos = DealProduct::join('deals', 'deal_products.deal_id', '=', 'deals.id')
            ->whereNull('deals.deleted_at')
            ->where('deal_products.tenant_id', session('tenant_id'))
            ->select(
                'deal_products.name as produto',
                'deal_products.reference as referencia',
                DB::raw('SUM(deal_products.quantity) as quantidade'),
                DB::raw('SUM(deal_products.total) as valor_total'),
                DB::raw('COUNT(DISTINCT deal_products.deal_id) as negocios'),
            )
            ->groupBy('deal_products.name', 'deal_products.reference')
            ->orderByDesc('valor_total')
            ->get();

        $csv = "Produto,Referência,Quantidade,Valor Total,Negócios\n";
        foreach ($produtos as $p) {
            $csv .= "\"{$p->produto}\",\"{$p->referencia}\",{$p->quantidade},{$p->valor_total},{$p->negocios}\n";
        }

        return response($csv, 200, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="produtos-stats.csv"',
        ]);
    }
}