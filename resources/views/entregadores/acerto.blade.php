@extends('default.layout', ['title' => 'Acerto do motoboy'])
@section('content')
@php $m = fn ($v) => 'R$ ' . __moeda($v); $aberto = $a->status === 'aberto'; @endphp
<div class="page-content">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <h5 class="mb-1">Acerto · {{ optional($a->motoboy)->nome }}
                <span class="badge bg-{{ $aberto ? 'warning text-dark' : 'success' }} align-middle">{{ $aberto ? 'A pagar' : 'Pago em ' . optional($a->pago_em)->format('d/m/Y') }}</span></h5>
            <div class="small text-muted">{{ $a->tipo === 'diario' ? 'Avulso' : 'Semanal' }} · {{ $a->periodoTexto() }} · vence {{ $a->vencimento->format('d/m/Y') }}</div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('entregadores.index') }}" class="btn btn-light"><i class="bx bx-arrow-back"></i> Motoboys</a>
            @if($aberto)
            <form method="post" action="{{ route('entregadores.excluir', $a->id) }}" onsubmit="return confirm('Excluir este acerto? As contas a pagar dele são apagadas e as rotas ficam livres para outro acerto.');">
                @csrf @method('DELETE') <button class="btn btn-outline-danger"><i class="bx bx-trash"></i> Excluir acerto</button>
            </form>
            @endif
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body"><div class="small text-muted text-uppercase">Repasse de fretes</div><div class="fs-4 fw-bold">{{ $m($a->valor_fretes) }}</div><div class="small text-muted">não é despesa (o cliente pagou)</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body"><div class="small text-muted text-uppercase">Extras</div><div class="fs-4 fw-bold text-danger">{{ $m($a->valor_extras) }}</div><div class="small text-muted">entra como despesa</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="card h-100 border-primary"><div class="card-body"><div class="small text-muted text-uppercase">Total a pagar</div><div class="fs-4 fw-bold">{{ $m($a->total()) }}</div><div class="small text-muted">{{ $a->rotas->count() }} rota(s)</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body small">
            <div class="text-muted text-uppercase">Contas a pagar</div>
            @foreach([$a->conta_fretes_id => 'Fretes', $a->conta_extras_id => 'Extras'] as $tid => $rot)
                @if($tid && ($t = $titulos[$tid] ?? null))
                    <div>{{ $rot }}: {{ $m($t->valor_integral) }} · {{ (int) $t->status === 1 ? 'pago' : ((float) $t->valor_pago > 0 ? 'pago em parte' : 'em aberto') }}</div>
                @endif
            @endforeach
            <a href="{{ route('conta-pagar.index') }}" class="d-inline-block mt-1">Ver em Contas a pagar</a>
        </div></div></div>
    </div>

    <form method="post" action="{{ route('entregadores.extras', $a->id) }}">
        @csrf
        <div class="card mb-3"><div class="card-body">
            <h6>Entregas</h6>
            <p class="small text-muted">O repasse é a soma dos fretes das rotas (o mesmo valor de "Pagamento ao motoboy" na rota). Use <b>extra</b> para o que o motoboy recebe além do frete do pedido (2ª caixa, entrega que deu errado, volta…).</p>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                <thead><tr><th>Rota</th><th>Cliente</th><th>Situação</th><th class="text-end">Frete</th><th style="width:130px">Extra (R$)</th><th style="min-width:200px">Motivo do extra</th></tr></thead>
                <tbody>
                @foreach($a->rotas as $r)
                    @foreach($r->itens as $i)
                        <tr>
                            <td class="small text-nowrap"><a href="{{ route('rotas-entrega.show', $r->id) }}" target="_blank">#{{ $r->id }}</a> · {{ $r->created_at->format('d/m') }}
                                @if($aberto && $loop->first)<button type="submit" form="tirar-{{ $r->id }}" class="btn btn-link btn-sm text-danger p-0 ms-1" title="Tirar esta rota do acerto" onclick="return confirm('Tirar a rota #{{ $r->id }} deste acerto?');"><i class="bx bx-x-circle"></i></button>@endif</td>
                            <td class="small">{{ $i->cliente_nome }} <span class="text-muted">· pedido #{{ $i->venda_id }}</span></td>
                            <td class="small">{{ $i->status_entrega === 'entregue' ? 'Entregue' : ($i->status_entrega === 'ocorrencia' ? 'Ocorrência' : ucfirst((string) $i->status_entrega)) }}</td>
                            <td class="text-end small">{{ $m($i->frete) }}</td>
                            <td><input name="extra[{{ $i->id }}][valor]" inputmode="decimal" class="form-control form-control-sm" value="{{ $i->motoboy_extra ? __moeda($i->motoboy_extra) : '' }}" @disabled(!$aberto)></td>
                            <td><input name="extra[{{ $i->id }}][motivo]" class="form-control form-control-sm" value="{{ $i->motoboy_extra_motivo }}" placeholder="Ex.: 2ª caixa, voltou sem entregar" list="motivos-extra" @disabled(!$aberto)></td>
                        </tr>
                    @endforeach
                @endforeach
                </tbody>
            </table></div>
            <datalist id="motivos-extra"><option value="2ª caixa"><option value="Entrega que deu errado"><option value="Voltou sem entregar"><option value="Entrega longe"></datalist>
            @if($aberto)<div class="d-flex justify-content-end mt-2"><button class="btn btn-outline-primary btn-sm"><i class="bx bx-save"></i> Salvar extras</button></div>@endif
        </div></div>
    </form>

    {{-- formulários de tirar rota (fora do formulário de extras) --}}
    @if($aberto)
        @foreach($a->rotas as $r)
            <form id="tirar-{{ $r->id }}" method="post" action="{{ route('entregadores.rota.remover', [$a->id, $r->id]) }}" class="d-none">@csrf @method('DELETE')</form>
        @endforeach
        @if($rotasLivres->isNotEmpty())
        <div class="card mb-3"><div class="card-body">
            <form method="post" action="{{ route('entregadores.rota.adicionar', $a->id) }}" class="row g-2 align-items-end">
                @csrf
                <div class="col-md-8"><label class="form-label small mb-0">Adicionar rota a este acerto</label>
                    <select name="rota_id" class="form-select" required><option value="">— escolha a rota —</option>
                        @foreach($rotasLivres as $r)<option value="{{ $r->id }}">#{{ $r->id }} · {{ $r->created_at->format('d/m/Y') }} · {{ $r->motoboy_nome ?: 'sem motoboy' }} · {{ $r->itens->count() }} entrega(s) · frete {{ $m($r->totalFrete()) }}</option>@endforeach
                    </select></div>
                <div class="col-md-4"><button class="btn btn-outline-primary w-100"><i class="bx bx-plus"></i> Adicionar rota</button></div>
            </form>
        </div></div>
        @endif
    @endif

    @if($partes && $pagamentos->isNotEmpty())
    <div class="card mb-3"><div class="card-body">
        <h6>Pagamentos registrados</h6>
        <div class="table-responsive"><table class="table table-sm align-middle mb-0">
            <thead><tr><th>Data</th><th>Como</th><th>Detalhe</th><th class="text-end">Valor</th><th></th></tr></thead>
            <tbody>
            @foreach($pagamentos as $p)
                <tr>
                    <td class="small">{{ \Carbon\Carbon::parse($p->data)->format('d/m/Y') }}</td>
                    <td class="small">@if($p->tipo === 'desconto')<span class="badge bg-info text-dark">Desconto</span>@elseif($p->tipo === 'saldo')<span class="badge bg-secondary">Saldo do motoboy</span>@else{{ $p->forma ?: 'Pagamento' }} · {{ $p->conta_nome }}@endif</td>
                    <td class="small">{{ $p->descricao }}@if($p->produto_nome)<div class="text-muted">{{ rtrim(rtrim(number_format((float) $p->quantidade, 2, ',', ''), '0'), ',') }}× {{ $p->produto_nome }} (saiu do estoque)</div>@endif
                        @if((float) $p->excedente > 0)<div class="text-success">R$ {{ __moeda($p->excedente) }} virou saldo do motoboy</div>@endif</td>
                    <td class="text-end fw-semibold">{{ $m($p->valor) }}</td>
                    <td class="text-end"><form method="post" action="{{ route('entregadores.pagamento.desfazer', [$a->id, $p->id]) }}" onsubmit="return confirm('Desfazer este pagamento? Os lançamentos são estornados{{ $p->produto_id ? ', o produto volta ao estoque' : '' }} e o acerto volta a mostrar o que falta.');">@csrf @method('DELETE')<button class="btn btn-link btn-sm text-danger p-0" title="Desfazer"><i class="bx bx-undo"></i></button></form></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    </div></div>
    @endif

    @if($aberto && $a->total() > 0 && $partes)
    <div class="card"><div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-baseline">
            <h6>Pagar o acerto</h6>
            <div class="small">Falta pagar <b class="fs-6">{{ $m($restante) }}</b>@if($saldoMotoboy > 0) · saldo do motoboy <b class="text-success">{{ $m($saldoMotoboy) }}</b>@elseif($saldoMotoboy < 0) · motoboy deve <b class="text-danger">{{ $m(abs($saldoMotoboy)) }}</b>@endif</div>
        </div>
        <form method="post" action="{{ route('entregadores.pagar', $a->id) }}" id="form-pagar">
            @csrf
            <div class="row g-2 mb-2">
                <div class="col-md-3"><label class="form-label small mb-0">Data</label><input type="date" name="data" class="form-control" value="{{ old('data', date('Y-m-d')) }}" required></div>
                @if($saldoMotoboy > 0)
                <div class="col-md-5"><label class="form-label small mb-0">Abater do saldo do motoboy</label>
                    <div class="input-group"><span class="input-group-text">R$</span><input name="usar_saldo" inputmode="decimal" class="form-control vl" value="{{ old('usar_saldo', __moeda(min($saldoMotoboy, $restante))) }}"></div>
                    <div class="form-text">ele tem {{ $m($saldoMotoboy) }} de pagamentos a mais / descontos anteriores</div></div>
                @endif
            </div>

            <div class="small fw-semibold mt-2">Pagamentos <span class="text-muted fw-normal">— pode dividir: um pedaço no PIX, outro em dinheiro…</span></div>
            <div id="linhas-pag">
                @foreach(old('pag', [['conta' => '', 'forma' => 'PIX', 'valor' => '']]) as $k => $l)
                <div class="row g-2 mb-1 linha-pag">
                    <div class="col-md-5"><select name="pag[{{ $k }}][conta]" class="form-select form-select-sm"><option value="">— saiu da conta —</option>@foreach($contas as $ct)<option value="{{ $ct->id }}" @selected((string) ($l['conta'] ?? '') === (string) $ct->id)>{{ $ct->nome }}</option>@endforeach</select></div>
                    <div class="col-md-3"><select name="pag[{{ $k }}][forma]" class="form-select form-select-sm">@foreach(['PIX', 'Dinheiro', 'Transferência'] as $f)<option @selected(($l['forma'] ?? '') === $f)>{{ $f }}</option>@endforeach</select></div>
                    <div class="col-md-3"><div class="input-group input-group-sm"><span class="input-group-text">R$</span><input name="pag[{{ $k }}][valor]" inputmode="decimal" class="form-control vl" value="{{ $l['valor'] ?? '' }}" placeholder="0,00"></div></div>
                    <div class="col-md-1"><button type="button" class="btn btn-sm btn-light w-100 tirar" title="Tirar">×</button></div>
                </div>
                @endforeach
            </div>
            <button type="button" class="btn btn-link btn-sm px-0" id="add-pag"><i class="bx bx-plus"></i> mais um pagamento</button>

            <div class="small fw-semibold mt-2">Descontos <span class="text-muted fw-normal">— o motoboy levou um perfume? Lança aqui o valor, sem precisar de venda</span></div>
            <div id="linhas-desc">
                @foreach(old('desc', []) as $k => $l)
                <div class="row g-2 mb-1 linha-desc">
                    <div class="col-md-5"><input name="desc[{{ $k }}][descricao]" class="form-control form-control-sm desc-nome" list="lista-produtos" value="{{ $l['descricao'] ?? '' }}" placeholder="O que levou (ex.: Yara 100ml)"><input type="hidden" name="desc[{{ $k }}][produto_id]" class="desc-pid" value="{{ $l['produto_id'] ?? '' }}"></div>
                    <div class="col-md-3"><div class="input-group input-group-sm"><span class="input-group-text">qtd</span><input name="desc[{{ $k }}][quantidade]" class="form-control desc-qtd" value="{{ $l['quantidade'] ?? 1 }}"></div></div>
                    <div class="col-md-3"><div class="input-group input-group-sm"><span class="input-group-text">R$</span><input name="desc[{{ $k }}][valor]" inputmode="decimal" class="form-control vl desc-vl" value="{{ $l['valor'] ?? '' }}" placeholder="0,00"></div></div>
                    <div class="col-md-1"><button type="button" class="btn btn-sm btn-light w-100 tirar" title="Tirar">×</button></div>
                </div>
                @endforeach
            </div>
            <button type="button" class="btn btn-link btn-sm px-0" id="add-desc"><i class="bx bx-plus"></i> desconto (perfume que o motoboy levou)</button>
            <datalist id="lista-produtos">@foreach($produtos as $pr)<option value="{{ $pr->nome }}" data-id="{{ $pr->id }}" data-preco="{{ __moeda($pr->valor_venda) }}">@endforeach</datalist>

            <div class="d-flex flex-wrap justify-content-between align-items-center border-top mt-2 pt-2 gap-2">
                <div class="small" id="resumo-pag"></div>
                <button class="btn btn-success"><i class="bx bx-check"></i> Registrar pagamento</button>
            </div>
            <div class="small text-muted mt-1">Pode pagar uma parte agora e o resto depois. Se passar do que falta, a diferença fica de <b>saldo do motoboy</b> e aparece para abater no próximo acerto.
                Se escolher o perfume da lista, ele sai do estoque; se só escrever, é só o desconto em dinheiro. O desconto não entra como venda no faturamento.</div>
        </form>
    </div></div>
    <script>
    (function () {
        const falta = {{ json_encode((float) $restante) }};
        const contasOpts = {!! json_encode($contas->map(fn ($c) => ['id' => $c->id, 'nome' => $c->nome])->values()) !!};
        const br = v => { v = String(v || '').trim(); if (!v) return 0; return parseFloat(v.replace(/\./g, '').replace(',', '.')) || 0; };
        const fmt = v => 'R$ ' + v.toLocaleString('pt-BR', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        const form = document.getElementById('form-pagar');
        let n = 100;
        function resumo() {
            let t = 0; form.querySelectorAll('.vl').forEach(i => t += br(i.value));
            const el = document.getElementById('resumo-pag');
            const d = Math.round((t - falta) * 100) / 100;
            el.innerHTML = 'Total informado <b>' + fmt(t) + '</b> · falta ' + fmt(falta) + ' → ' +
                (Math.abs(d) < 0.005 ? '<span class="text-success fw-semibold">quita o acerto</span>'
                 : d > 0 ? '<span class="text-success fw-semibold">sobra ' + fmt(d) + ' de saldo para o motoboy</span>'
                 : '<span class="text-warning fw-semibold">fica faltando ' + fmt(-d) + '</span>');
        }
        function ligar(row) {
            row.querySelector('.tirar')?.addEventListener('click', () => { row.remove(); resumo(); });
            row.querySelectorAll('.vl').forEach(i => i.addEventListener('input', resumo));
            const nome = row.querySelector('.desc-nome');
            if (nome) nome.addEventListener('change', () => {
                const op = [...document.querySelectorAll('#lista-produtos option')].find(o => o.value === nome.value);
                row.querySelector('.desc-pid').value = op ? op.dataset.id : '';
                const vl = row.querySelector('.desc-vl');
                if (op && !vl.value) { vl.value = op.dataset.preco; resumo(); }
            });
        }
        document.querySelectorAll('.linha-pag, .linha-desc').forEach(ligar);
        form.querySelectorAll('[name=usar_saldo]').forEach(i => i.addEventListener('input', resumo));
        const novaLinha = (alvo, cls, html) => { const d = document.createElement('div'); d.className = 'row g-2 mb-1 ' + cls; d.innerHTML = html; document.getElementById(alvo).appendChild(d); ligar(d); };
        const btnTirar = '<div class="col-md-1"><button type="button" class="btn btn-sm btn-light w-100 tirar" title="Tirar">×</button></div>';
        document.getElementById('add-pag').addEventListener('click', () => {
            const k = n++;
            novaLinha('linhas-pag', 'linha-pag',
                '<div class="col-md-5"><select name="pag[' + k + '][conta]" class="form-select form-select-sm"><option value="">— saiu da conta —</option>' +
                contasOpts.map(c => '<option value="' + c.id + '">' + String(c.nome).replace(/</g, '&lt;') + '</option>').join('') + '</select></div>' +
                '<div class="col-md-3"><select name="pag[' + k + '][forma]" class="form-select form-select-sm"><option>PIX</option><option selected>Dinheiro</option><option>Transferência</option></select></div>' +
                '<div class="col-md-3"><div class="input-group input-group-sm"><span class="input-group-text">R$</span><input name="pag[' + k + '][valor]" inputmode="decimal" class="form-control vl" placeholder="0,00"></div></div>' + btnTirar);
        });
        document.getElementById('add-desc').addEventListener('click', () => {
            const k = n++;
            novaLinha('linhas-desc', 'linha-desc',
                '<div class="col-md-5"><input name="desc[' + k + '][descricao]" class="form-control form-control-sm desc-nome" list="lista-produtos" placeholder="O que levou (ex.: Yara 100ml)"><input type="hidden" name="desc[' + k + '][produto_id]" class="desc-pid"></div>' +
                '<div class="col-md-3"><div class="input-group input-group-sm"><span class="input-group-text">qtd</span><input name="desc[' + k + '][quantidade]" class="form-control desc-qtd" value="1"></div></div>' +
                '<div class="col-md-3"><div class="input-group input-group-sm"><span class="input-group-text">R$</span><input name="desc[' + k + '][valor]" inputmode="decimal" class="form-control vl desc-vl" placeholder="0,00"></div></div>' + btnTirar);
        });
        form.addEventListener('submit', e => {
            let t = 0; form.querySelectorAll('.vl').forEach(i => t += br(i.value));
            if (t <= 0) { e.preventDefault(); alert('Informe pelo menos um valor.'); return; }
            if (!confirm('Registrar ' + fmt(t) + ' no acerto de {{ addslashes(optional($a->motoboy)->nome) }}?')) e.preventDefault();
        });
        resumo();
    })();
    </script>
    @endif

    @if($aberto && $a->total() > 0 && !$partes)
    <div class="card"><div class="card-body">
        <h6>Pagar o acerto</h6>
        <form method="post" action="{{ route('entregadores.pagar', $a->id) }}" class="row g-2 align-items-end" onsubmit="return confirm('Confirmar o pagamento de {{ $m($a->total()) }} a {{ addslashes(optional($a->motoboy)->nome) }}?');">
            @csrf
            <div class="col-md-4"><label class="form-label small mb-0">Saiu da conta</label>
                <select name="fin_conta_id" class="form-select" required><option value="">— escolha —</option>@foreach($contas as $ct)<option value="{{ $ct->id }}">{{ $ct->nome }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label small mb-0">Data</label><input type="date" name="data" class="form-control" value="{{ date('Y-m-d') }}" required></div>
            <div class="col-md-2"><label class="form-label small mb-0">Forma</label><select name="forma" class="form-select"><option>PIX</option><option>Dinheiro</option><option>Transferência</option></select></div>
            <div class="col-md-3"><button class="btn btn-success w-100"><i class="bx bx-check"></i> Pagar {{ $m($a->total()) }}</button></div>
            <div class="col-12 small text-muted">Lança as duas saídas no extrato (fretes na categoria Entregas, extras em Extras do motoboy) e dá baixa nas contas a pagar. Também dá para pagar direto em Contas a pagar: o acerto fecha sozinho.</div>
        </form>
    </div></div>
    @endif
</div>
@endsection
