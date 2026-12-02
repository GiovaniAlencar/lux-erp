@extends('default.layout', ['title' => 'Vendas × entradas'])
@section('content')
@php
    $m = fn ($v) => 'R$ ' . __moeda($v);
    $rotulos = [
        'ok' => ['Recebido certo', 'success'],
        'provavel' => ['Bate pela descrição: vincular', 'info'],
        'parcial' => ['Falta receber', 'warning'],
        'sem' => ['Nenhuma entrada', 'danger'],
        'a_mais' => ['Entrou a mais', 'primary'],
    ];
@endphp
<div class="page-content">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h5 class="mb-0">Vendas × entradas nas contas</h5>
            <div class="small text-muted">Vendas de {{ $ini->format('d/m/Y') }} a {{ $fim->format('d/m/Y') }} comparadas com o que entrou nas contas (todas) com o número do pedido.</div>
        </div>
        <form method="get" class="d-flex flex-wrap gap-2 align-items-center">
            <input type="month" name="mes" value="{{ $mes }}" class="form-control form-control-sm" onchange="this.form.submit()">
            <div class="form-check form-switch mb-0 ms-1">
                <input class="form-check-input" type="checkbox" name="todas" value="1" id="todas" @checked($todas) onchange="this.form.submit()">
                <label class="form-check-label small" for="todas">mostrar também as que bateram</label>
            </div>
        </form>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body">
            <div class="small text-muted text-uppercase">Vendido no período</div>
            <div class="fs-4 fw-bold">{{ $m($t['vendido']) }}</div>
            <div class="small text-muted">{{ $t['vendas'] }} vendas (com frete)</div>
        </div></div></div>
        <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body">
            <div class="small text-muted text-uppercase">Recebido</div>
            <div class="fs-4 fw-bold text-success">{{ $m($t['extrato'] + $t['fora'] + $t['descricao']) }}</div>
            <div class="small text-muted">extrato {{ $m($t['extrato']) }}@if($t['fora'] > 0) · fora do extrato {{ $m($t['fora']) }}@endif @if($t['descricao'] > 0) · pela descrição {{ $m($t['descricao']) }}@endif</div>
        </div></div></div>
        <div class="col-6 col-lg-3"><div class="card h-100 border-warning"><div class="card-body">
            <div class="small text-muted text-uppercase">Falta receber hoje</div>
            <div class="fs-4 fw-bold text-danger">{{ $m($t['falta']) }}</div>
            <div class="small text-muted">{{ $t['sem'] }} sem nenhuma entrada · {{ $t['parcial'] }} parciais</div>
        </div></div></div>
        <div class="col-6 col-lg-3"><div class="card h-100 border-success"><div class="card-body">
            <div class="small text-muted text-uppercase">A receber em {{ $fim->format('d/m') }}</div>
            <div class="fs-4 fw-bold">{{ $m($t['falta'] + $t['depois']) }}</div>
            <div class="small text-muted">falta hoje + {{ $m($t['depois']) }} que só entrou depois de {{ $fim->format('d/m') }}</div>
        </div></div></div>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-2 small">
        @foreach($rotulos as $k => [$txt, $cor])
            <span class="badge bg-{{ $cor }} {{ in_array($cor, ['warning', 'info']) ? 'text-dark' : '' }}">{{ $txt }}: {{ $t[$k] }}</span>
        @endforeach
        @if($t['mais'] > 0)<span class="text-muted">entrou a mais no total: {{ $m($t['mais']) }}</span>@endif
    </div>

    <div class="card mb-3"><div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light"><tr>
                    <th>Pedido</th><th>Data</th><th>Cliente</th><th class="text-end">Venda</th>
                    <th class="text-end">No extrato</th><th class="text-end">Fora do extrato</th><th class="text-end">Pela descrição</th>
                    <th class="text-end">Diferença</th><th>Situação</th>
                </tr></thead>
                <tbody>
                @forelse($linhas as $l)
                    @php [$txt, $cor] = $rotulos[$l['situacao']]; @endphp
                    <tr>
                        <td><a href="{{ route('vendas.show', $l['id']) }}" target="_blank" class="fw-semibold">#{{ $l['id'] }}</a></td>
                        <td class="text-nowrap">{{ $l['data'] }}</td>
                        <td>{{ $l['cliente'] ?: '—' }}
                            @if($l['forma'] && $l['forma'] !== 'a_vista')<span class="badge bg-light text-dark border">a prazo</span>@endif
                        </td>
                        <td class="text-end text-nowrap">{{ $m($l['total']) }}</td>
                        <td class="text-end text-nowrap">{{ $l['extrato'] ? $m($l['extrato']) : '—' }}
                            @if($l['depois'] > 0)<div class="small text-muted">{{ $m($l['depois']) }} após {{ $fim->format('d/m') }}</div>@endif</td>
                        <td class="text-end text-nowrap" @if($l['fora_obs']) title="{{ $l['fora_obs'] }}" @endif>{{ $l['fora'] ? $m($l['fora']) : '—' }}
                            @if($l['fora'])<i class="bx bx-info-circle text-muted"></i>@endif</td>
                        <td class="text-end text-nowrap">{{ $l['descricao'] ? $m($l['descricao']) : '—' }}</td>
                        <td class="text-end text-nowrap fw-semibold {{ $l['dif'] > 0.01 ? 'text-danger' : ($l['dif'] < -0.01 ? 'text-primary' : '') }}">{{ abs($l['dif']) > 0.01 ? $m($l['dif']) : '—' }}</td>
                        <td><span class="badge bg-{{ $cor }} {{ in_array($cor, ['warning', 'info']) ? 'text-dark' : '' }}">{{ $txt }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted py-4">Todas as vendas do período bateram com as entradas. 🎉</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div></div>

    <div class="card"><div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="mb-0">Entradas sem venda no período <span class="text-muted small">({{ $soltas->count() }} · {{ $m($t['soltas']) }})</span></h6>
            <span class="small text-muted">Dinheiro que entrou nas contas sem o número do pedido. Vincule ao pedido certo; o que não for venda (aporte, devolução de fornecedor...) pode ficar.</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light"><tr><th>Data</th><th>Conta</th><th>Descrição</th><th class="text-end">Valor</th><th style="width:230px">Vincular ao pedido</th></tr></thead>
                <tbody>
                @forelse($soltas as $s)
                    <tr>
                        <td class="text-nowrap">{{ \Carbon\Carbon::parse($s->data)->format('d/m') }}</td>
                        <td class="text-nowrap">{{ $s->conta }}</td>
                        <td>{{ $s->descricao }} @if($s->origem === 'ajuste')<span class="badge bg-light text-dark border">ajuste</span>@endif
                            @if(isset($sugestao[$s->id]))<span class="badge bg-info text-dark">parece o pedido #{{ $sugestao[$s->id] }}</span>@endif</td>
                        <td class="text-end text-nowrap">{{ $m($s->valor) }}</td>
                        <td>
                            <form method="post" action="{{ route('fin.vincular-venda', $s->id) }}" class="d-flex gap-1"
                                  onsubmit="return confirm('Ligar esta entrada de {{ $m($s->valor) }} ao pedido #' + this.venda_id.value + '? Vira um comprovante do pedido.');">
                                @csrf
                                <input name="venda_id" type="number" min="1" class="form-control form-control-sm" placeholder="nº do pedido" value="{{ $sugestao[$s->id] ?? '' }}" required>
                                <button class="btn btn-sm btn-outline-primary text-nowrap"><i class="bx bx-link"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">Nenhuma entrada sem pedido no período.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div></div>

    <div class="small text-muted mt-3">
        <b>Como ler:</b> "No extrato" = entradas ligadas ao pedido (comprovante anexado na venda ou "vincular" no extrato), em qualquer data.
        "Fora do extrato" = comprovante anexado sem entrada no extrato (dinheiro sem conta, saldo do cliente, comprovante antigo ou entrada estornada); passe o mouse para ver.
        "Pela descrição" = entrada sem vínculo que cita o número do pedido no texto; conta como recebido, mas vincule para ficar certo.
        Venda <b>a prazo</b> com diferença pode ser parcela ainda não vencida.
    </div>
</div>
@endsection
