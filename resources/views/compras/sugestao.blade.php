@extends('default.layout', ['title' => 'Sugestão de compra'])
@section('content')
@php
    $n = fn ($v, $d = 0) => $d > 0 ? rtrim(rtrim(number_format((float) $v, $d, ',', '.'), '0'), ',') : number_format((float) $v, 0, ',', '.'); // só tira zeros depois da vírgula
    $corCurva = ['A' => 'danger', 'B' => 'warning', 'C' => 'secondary'];
@endphp
<div class="page-content">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h5 class="mb-0">Sugestão de compra</h5>
            <div class="small text-muted">
                Pelo estoque e pelo ritmo de venda (dias sem estoque não contam).
                Prazo {{ $cfg['prazo'] }} dias · folga A {{ $cfg['folga']['A'] }} / B {{ $cfg['folga']['B'] }} / C {{ $cfg['folga']['C'] }} dias.
                @if($r['simulando'])<span class="badge bg-info text-dark">Simulação em {{ \Carbon\Carbon::parse($r['ref'])->format('d/m/Y') }}</span>@endif
            </div>
        </div>
        @if($pedidosAtivo)<a href="{{ route('compra-pedidos.index') }}" class="btn btn-light btn-sm"><i class="bx bx-cart"></i> Pedidos de compra</a>@endif
    </div>

    @if($alertasA)
        <div class="alert alert-danger py-2"><i class="bx bx-error"></i> <b>{{ $alertasA }} produto(s) da curva A</b> acabam em menos de {{ $cfg['alerta']['A'] }} dias. Eles estão no topo da lista.</div>
    @endif

    @if($aviseProdutos)
        <div class="alert alert-warning py-2"><i class="bx bx-bell"></i> <b>{{ $aviseClientes }} pedido(s) de "avise-me"</b> no site esperando {{ $aviseProdutos }} produto(s) voltar. É cliente já querendo comprar.
            <a href="{{ request()->fullUrlWithQuery(['mostrar' => 'avise']) }}" class="alert-link">Ver só esses</a></div>
    @endif

    @if($zeradosLongo && $f['mostrar'] !== 'zerados')
        <div class="alert alert-secondary py-2"><i class="bx bx-time"></i> {{ $zeradosLongo }} produto(s) <b>zerados há mais de 90 dias</b> que vendiam antes (falta no mercado, esquecidos…).
            <a href="{{ request()->fullUrlWithQuery(['mostrar' => 'zerados']) }}" class="alert-link">Ver esses</a></div>
    @endif

    <form method="get" class="card mb-3"><div class="card-body py-2">
        <div class="row g-2 align-items-end">
            <div class="col-md-3"><label class="form-label small mb-0">Marca</label>
                <select name="marca_id" class="form-select form-select-sm" onchange="this.form.submit()"><option value="">Todas</option>@foreach($marcas as $id => $nome)<option value="{{ $id }}" @selected($f['marca_id'] == $id)>{{ $nome }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label small mb-0">Categoria</label>
                <select name="categoria_id" class="form-select form-select-sm" onchange="this.form.submit()"><option value="">Todas</option>@foreach($categorias as $id => $nome)<option value="{{ $id }}" @selected($f['categoria_id'] == $id)>{{ $nome }}</option>@endforeach</select></div>
            <div class="col-6 col-md-1"><label class="form-label small mb-0">Curva</label>
                <select name="curva" class="form-select form-select-sm" onchange="this.form.submit()"><option value="">Todas</option>@foreach(['A', 'B', 'C'] as $c)<option @selected($f['curva'] === $c)>{{ $c }}</option>@endforeach</select></div>
            <div class="col-6 col-md-2"><label class="form-label small mb-0">Mostrar</label>
                <select name="mostrar" class="form-select form-select-sm" onchange="this.form.submit()"><option value="comprar" @selected(!in_array($f['mostrar'], ['todos', 'avise', 'zerados'], true))>Só o que comprar</option><option value="avise" @selected($f['mostrar'] === 'avise')>Só com avise-me</option><option value="zerados" @selected($f['mostrar'] === 'zerados')>Zerados há tempo</option><option value="todos" @selected($f['mostrar'] === 'todos')>Todos</option></select></div>
            <div class="col-md-2"><label class="form-label small mb-0">Buscar</label><input name="q" value="{{ $f['q'] }}" class="form-control form-control-sm" placeholder="produto ou marca"></div>
            <div class="col-md-2 d-flex gap-1">
                <button class="btn btn-sm btn-primary flex-grow-1"><i class="bx bx-search"></i></button>
                <button type="button" class="btn btn-sm btn-light" data-bs-toggle="collapse" data-bs-target="#ajustes" title="Prazo, folga, simulação"><i class="bx bx-slider-alt"></i></button>
            </div>
        </div>
        <div class="collapse mt-2" id="ajustes">
            <div class="row g-2 align-items-end small">
                <div class="col-4 col-md-2"><label class="form-label small mb-0">Prazo de entrega (dias)</label><input name="prazo" type="number" min="0" value="{{ request('prazo', $cfg['prazo']) }}" class="form-control form-control-sm"></div>
                <div class="col-4 col-md-2"><label class="form-label small mb-0">Folga curva A</label><input name="folga_a" type="number" min="0" value="{{ request('folga_a', $cfg['folga']['A']) }}" class="form-control form-control-sm"></div>
                <div class="col-4 col-md-2"><label class="form-label small mb-0">Folga curva B</label><input name="folga_b" type="number" min="0" value="{{ request('folga_b', $cfg['folga']['B']) }}" class="form-control form-control-sm"></div>
                <div class="col-4 col-md-2"><label class="form-label small mb-0">Folga curva C</label><input name="folga_c" type="number" min="0" value="{{ request('folga_c', $cfg['folga']['C']) }}" class="form-control form-control-sm"></div>
                <div class="col-8 col-md-3"><label class="form-label small mb-0">Simular como se fosse o dia</label><input name="data_ref" type="date" value="{{ request('data_ref') }}" max="{{ date('Y-m-d') }}" class="form-control form-control-sm"></div>
                <div class="col-12 text-muted">Os ajustes valem só para esta consulta. Para mudar o padrão: LUX_COMPRAS_PRAZO / _FOLGA_A / _B / _C no .env. A simulação mostra o que a tela diria naquele dia (sem pedidos a caminho).</div>
            </div>
        </div>
    </div></form>

    <form method="post" action="{{ route('compras.sugestao.pedido') }}" id="form-sug">
        @csrf
        <div class="card"><div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr>
                        <th style="width:28px"><input type="checkbox" class="form-check-input" id="marcar-todos" title="Marcar todos com sugestão"></th>
                        <th>Produto</th><th class="text-center">Curva</th>
                        <th class="text-end">Estoque</th><th class="text-end">A caminho</th>
                        <th class="text-end" title="Vendas por dia com estoque: últimos 14 dias / últimos 60 dias">Venda/dia<div class="small fw-normal">14d / 60d</div></th>
                        <th class="text-end">Acaba em</th>
                        <th>Últimas compras</th>
                        <th class="text-end" style="width:110px">Comprar</th>
                    </tr></thead>
                    <tbody>
                    @forelse($linhas as $i => $l)
                        <tr class="{{ $l['alerta'] ? 'table-danger' : '' }}">
                            <td>
                                <input type="hidden" name="itens[{{ $i }}][produto_id]" value="{{ $l['id'] }}" class="campo">
                                <input type="checkbox" name="itens[{{ $i }}][marcado]" value="1" class="form-check-input chk" @checked($l['alerta'] && $l['sugestao'] > 0)>
                            </td>
                            <td style="min-width:220px">
                                <div class="fw-semibold">{{ $l['nome'] }}</div>
                                <div class="small text-muted">{{ $l['marca'] ?: 'sem marca' }}{{ $l['categoria'] ? ' · ' . $l['categoria'] : '' }}</div>
                                @if($l['zerado_longo'])<span class="badge bg-secondary" title="Sem estoque e sem venda nos últimos 90 dias. A venda/dia é do período antes de zerar.">zerado desde {{ $l['zerado_desde'] }} · vendia {{ $n($l['ritmo'], 1) }}/dia</span>@endif
                                @if($l['avise'] > 0)<span class="badge bg-warning text-dark" title="Clientes que pediram no site para avisar quando chegar (desde {{ $l['avise_desde'] }})"><i class="bx bx-bell"></i> {{ $l['avise'] }} no avise-me desde {{ $l['avise_desde'] }}</span>@endif
                            </td>
                            <td class="text-center"><span class="badge bg-{{ $corCurva[$l['curva']] }}">{{ $l['curva'] }}</span></td>
                            <td class="text-end">{{ $n($l['estoque']) }}</td>
                            <td class="text-end">{{ $l['caminho'] ? $n($l['caminho']) : '—' }}</td>
                            <td class="text-end text-nowrap">
                                {{ $n($l['ritmo_recente'], 1) }} / {{ $n($l['ritmo_normal'], 1) }}
                                @if($l['pico'])<div><span class="badge bg-warning text-dark" title="Os últimos 14 dias venderam mais de 1,5× o normal">em pico</span></div>@endif
                                @if($l['dias_com_estoque_60'] < 45 && $l['vendido_60'] > 0)<div class="small text-muted" title="Dias com estoque nos últimos 60">{{ $l['dias_com_estoque_60'] }} dias c/ estoque</div>@endif
                            </td>
                            <td class="text-end text-nowrap">
                                @if($l['dias_acaba'] === null)<span class="text-muted">sem venda</span>
                                @elseif($l['estoque'] <= 0)<span class="badge bg-danger">zerado</span>
                                @else<b class="{{ $l['alerta'] ? 'text-danger' : '' }}">{{ $n($l['dias_acaba']) }} dias</b><div class="small text-muted">{{ $l['acaba_em'] }}</div>@endif
                            </td>
                            <td class="small text-nowrap">
                                @forelse($fornecedoresUlt[$l['id']] ?? [] as $u)
                                    <div>{{ \Illuminate\Support\Str::limit($u['fornecedor'], 18) }}: {{ $u['moeda'] === 'USD' ? 'US$' : 'R$' }} {{ number_format($u['preco'], 2, ',', '.') }} <span class="text-muted">{{ \Carbon\Carbon::parse($u['data'])->format('d/m/y') }}</span></div>
                                @empty<span class="text-muted">—</span>@endforelse
                            </td>
                            <td class="text-end">
                                <input type="number" min="0" step="1" name="itens[{{ $i }}][qtd]" value="{{ $l['sugestao'] }}" class="form-control form-control-sm text-end campo qtd" style="width:90px;margin-left:auto">
                                @if($l['pico'] && $l['sugestao_pico'] != $l['sugestao'])
                                    <button type="button" class="btn btn-link btn-sm p-0 small usar-pico" data-v="{{ $l['sugestao_pico'] }}" title="Repor pelo ritmo dos últimos 14 dias">pelo pico: {{ $l['sugestao_pico'] }}</button>
                                @endif
                                <div class="small text-muted" title="Estoque-alvo: prazo + folga da curva">alvo {{ $l['alvo_dias'] }}d</div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">Nada para comprar com esses filtros. 👍</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div></div>

        @if($pedidosAtivo && count($linhas))
        <div class="card mt-3"><div class="card-body">
            <div class="row g-2 align-items-end">
                <div class="col-md-4"><label class="form-label small mb-0">Fornecedor do pedido</label>
                    <select name="fornecedor_id" class="form-select form-select-sm"><option value="">— digitar ao lado —</option>@foreach($fornecedores as $fo)<option value="{{ $fo->id }}">{{ $fo->razao_social }}</option>@endforeach</select></div>
                <div class="col-md-3"><label class="form-label small mb-0">ou nome (sem cadastro)</label><input name="fornecedor_nome" class="form-control form-control-sm" maxlength="150"></div>
                <div class="col-6 col-md-2"><label class="form-label small mb-0">Moeda</label><select name="moeda" class="form-select form-select-sm"><option value="BRL">Real (R$)</option><option value="USD">Dólar (US$)</option></select></div>
                <div class="col-6 col-md-3"><button class="btn btn-success btn-sm w-100" id="btn-gerar"><i class="bx bx-cart-add"></i> Gerar pedido com <span id="qtd-marcados">0</span> produto(s)</button></div>
            </div>
            <div class="small text-muted mt-2">Cria um <b>rascunho</b> em Pedidos de compra para você conferir preços e quantidades. Rascunhos e pedidos abertos já contam como "a caminho" aqui, então a sugestão desses produtos cai. Se for só cotar com vários fornecedores, apague os rascunhos que não fechar.</div>
        </div></div>
        @endif
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var chks = Array.prototype.slice.call(document.querySelectorAll('.chk'));
    var conta = document.getElementById('qtd-marcados');
    function contar() { if (conta) conta.textContent = chks.filter(function (c) { return c.checked; }).length; }
    chks.forEach(function (c) { c.addEventListener('change', contar); });
    var todos = document.getElementById('marcar-todos');
    if (todos) todos.addEventListener('change', function () {
        chks.forEach(function (c) {
            var q = c.closest('tr').querySelector('.qtd');
            c.checked = todos.checked && q && parseFloat(q.value) > 0;
        });
        contar();
    });
    document.querySelectorAll('.qtd').forEach(function (q) {
        q.addEventListener('input', function () { var c = q.closest('tr').querySelector('.chk'); if (c && parseFloat(q.value) > 0) { c.checked = true; contar(); } });
    });
    document.querySelectorAll('.usar-pico').forEach(function (b) {
        b.addEventListener('click', function () { var q = b.closest('td').querySelector('.qtd'); q.value = b.dataset.v; q.dispatchEvent(new Event('input')); });
    });
    var form = document.getElementById('form-sug');
    if (form) form.addEventListener('submit', function (e) {
        var marcados = chks.filter(function (c) { return c.checked; });
        if (!marcados.length) { e.preventDefault(); alert('Marque pelo menos um produto.'); return; }
        // só envia as linhas marcadas (evita estourar o limite de campos do PHP)
        chks.forEach(function (c) {
            if (!c.checked) c.closest('tr').querySelectorAll('.campo').forEach(function (i) { i.disabled = true; });
        });
    });
    contar();
});
</script>
@endsection
