<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Folha de inventário para imprimir: código, descrição, estoque no sistema e 4 quadros para a contagem, por categoria. Sem valores. */
class FolhaInventarioController extends Controller
{
    public function folha(Request $request)
    {
        $u = session('user_logged');
        if (!($u['adm'] ?? false) && empty($u['super'])) {
            abort(403, 'Somente administradores.');
        }
        $emp = (int) $request->empresa_id;
        $cats = DB::table('categorias')->where('empresa_id', $emp)->orderBy('nome')->get(['id', 'nome']);
        $escolhidas = array_map('intval', (array) $request->input('categoria', []));
        $zerados = $request->boolean('zerados');
        $gerar = $request->has('gerar');

        $grupos = collect();
        if ($gerar) {
            $estoque = DB::table('estoques')->groupBy('produto_id')->selectRaw('produto_id, SUM(quantidade) q');
            $grupos = DB::table('produtos as p')
                ->leftJoinSub($estoque, 'e', 'e.produto_id', '=', 'p.id')
                ->leftJoin('categorias as c', 'c.id', '=', 'p.categoria_id')
                ->where('p.empresa_id', $emp)
                ->when(Schema::hasColumn('produtos', 'inativo'), fn ($q) => $q->where(fn ($w) => $w->whereNull('p.inativo')->orWhere('p.inativo', 0)))
                ->when($escolhidas, fn ($q) => $q->whereIn('p.categoria_id', $escolhidas))
                ->when(!$zerados, fn ($q) => $q->where('e.q', '>', 0))
                ->orderBy('c.nome')->orderBy('p.nome')
                ->get(['p.id', 'p.nome', 'c.nome as categoria', DB::raw('COALESCE(e.q, 0) as estoque')])
                ->groupBy(fn ($p) => $p->categoria ?: 'Sem categoria');
        }
        return view('estoque.inventario_folha', compact('cats', 'escolhidas', 'zerados', 'gerar', 'grupos'));
    }
}
