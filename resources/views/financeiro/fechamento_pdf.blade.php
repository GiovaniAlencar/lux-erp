@php
    $m = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
    $nomeMes = \Carbon\Carbon::createFromFormat('Y-m-d', $mes . '-01')->locale('pt_BR')->translatedFormat('F \d\e Y');
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>Fechamento {{ $nomeMes }}</title>
<style>
    @page { margin: 22px 26px 34px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1a1a1a; }
    h1 { font-size: 17px; margin: 0; }
    h2 { font-size: 11px; margin: 14px 0 5px; padding-bottom: 3px; border-bottom: 1.5px solid #C9A24D; text-transform: uppercase; letter-spacing: .5px; }
    .topo { border-bottom: 3px solid #0B0B0C; padding-bottom: 6px; margin-bottom: 8px; }
    .muted { color: #777; }
    .badge { display: inline-block; padding: 2px 6px; border-radius: 3px; font-size: 8.5px; font-weight: bold; }
    .ok { background: #DCFCE7; color: #166534; }
    .aberto { background: #FEF3C7; color: #92400E; }
    table { width: 100%; border-collapse: collapse; }
    td, th { padding: 2.5px 4px; vertical-align: top; }
    .r { text-align: right; white-space: nowrap; }
    .cards td { width: 25%; border: 1px solid #E5E0D5; padding: 6px 8px; }
    .cards .rot { font-size: 8px; text-transform: uppercase; color: #777; }
    .cards .val { font-size: 13px; font-weight: bold; margin-top: 2px; }
    .lista tr td { border-bottom: 1px solid #F0ECE3; }
    .grupo td { background: #F7F5F0; font-weight: bold; border-bottom: 1px solid #E5E0D5; }
    .total td { font-weight: bold; border-top: 1.5px solid #333; font-size: 10.5px; }
    .neg { color: #B91C1C; }
    .pos { color: #15803D; }
    .rodape { position: fixed; bottom: -22px; left: 0; right: 0; font-size: 7.5px; color: #999; }
    .col { width: 49%; display: inline-block; vertical-align: top; }
</style>
</head>
<body>
<div class="rodape">LUX Perfumes Distribuidora · Fechamento de {{ $nomeMes }} · gerado em {{ now()->format('d/m/Y H:i') }}</div>

<div class="topo">
    <h1>Fechamento de {{ ucfirst($nomeMes) }}</h1>
    <div class="muted" style="margin-top:3px">
        {{ $r['periodo'][0] }} a {{ $r['periodo'][1] }} ·
        @if($fechado)<span class="badge ok">FECHADO EM {{ \Carbon\Carbon::parse($reg->fechado_em)->format('d/m/Y H:i') }}</span>
        @else<span class="badge aberto">ABERTO · PRÉVIA (números ao vivo)</span>@endif
    </div>
</div>

<table class="cards">
    <tr>
        <td><div class="rot">Vendas</div><div class="val">{{ $m($r['faturamento']) }}</div><div class="muted">custo dos produtos {{ $m($r['cmv']) }}</div></td>
        <td><div class="rot">Lucro bruto</div><div class="val">{{ $m($r['lucro_bruto']) }}</div><div class="muted">margem {{ number_format($r['margem'], 1, ',', '') }}%</div></td>
        <td><div class="rot">Despesas</div><div class="val neg">{{ $m($r['despesas']) }}</div><div class="muted">{{ count($r['despesas_grupos']) }} categoria(s)</div></td>
        <td><div class="rot">Líquido do mês</div><div class="val {{ $r['liquido'] < 0 ? 'neg' : 'pos' }}">{{ $m($r['liquido']) }}</div><div class="muted">lucro bruto − despesas</div></td>
    </tr>
</table>

<h2>Despesas do mês</h2>
<table class="lista">
    @foreach($r['despesas_grupos'] as $g)
        <tr class="grupo"><td colspan="2">{{ $g['categoria'] }} <span class="muted">({{ count($g['itens']) }})</span></td><td class="r">{{ $m($g['total']) }}</td></tr>
        @foreach($g['itens'] as $i)
            <tr><td class="muted" style="width:62px">{{ $i['data'] }}</td><td>{{ $i['descricao'] }}@if(empty($i['pago'])) <span class="muted">(a pagar)</span>@endif</td><td class="r">{{ $m($i['valor']) }}</td></tr>
        @endforeach
    @endforeach
    <tr class="total"><td colspan="2">Total de despesas</td><td class="r neg">{{ $m($r['despesas']) }}</td></tr>
</table>
@if(!empty($r['fora_despesa']))
    <div class="muted" style="margin-top:4px">Fora da despesa (lançados, mas não diminuem o lucro):
        @foreach($r['fora_despesa'] as $f){{ $f['descricao'] }} {{ $m($f['valor']) }}@if(!$loop->last); @endif @endforeach
    </div>
@endif

<h2>Divisão entre sócios</h2>
<table class="lista">
    <tr><td>Líquido do mês</td><td class="r">{{ $m($r['liquido']) }}</td></tr>
    @if($r['reinvestimento'] > 0)
        <tr><td>Reinvestimento (fica na loja)</td><td class="r">− {{ $m($r['reinvestimento']) }}</td></tr>
        <tr><td><b>Para dividir</b></td><td class="r"><b>{{ $m($r['base_socios']) }}</b></td></tr>
    @endif
</table>
<table class="lista" style="margin-top:4px">
    <tr class="grupo"><td>Sócio</td><td class="r">%</td><td class="r">Parte</td><td class="r">Retiradas</td><td class="r">Saldo a receber</td></tr>
    @foreach($r['socios'] as $s)
        <tr>
            <td><b>{{ $s['nome'] }}</b>
                @foreach($s['retiradas'] as $x)<div class="muted">{{ $x['descricao'] ?: 'retirada' }}: {{ $m($x['valor']) }}</div>@endforeach
            </td>
            <td class="r">{{ rtrim(rtrim(number_format((float) $s['pct'], 2, ',', ''), '0'), ',') }}%</td>
            <td class="r">{{ $m($s['parte']) }}</td>
            <td class="r">{{ $m($s['retiradas_total']) }}</td>
            <td class="r"><b class="{{ $s['saldo'] < 0 ? 'neg' : '' }}">{{ $m($s['saldo']) }}</b></td>
        </tr>
    @endforeach
</table>

<h2>Posição da loja em {{ $r['periodo'][1] }}</h2>
<table class="lista">
    <tr><td>Saldo nas contas
        <div class="muted">@foreach($r['contas'] as $c){{ $c['nome'] }}: {{ $m($c['saldo']) }}@if(!$loop->last) · @endif @endforeach</div></td>
        <td class="r">{{ $m($r['saldo_final']) }}</td></tr>
    <tr><td>Custo do estoque
        <div class="muted">{{ !empty($r['estoque_gravado']) ? 'do fim do mês' : 'quantidade × custo no momento do cálculo' }}</div></td>
        <td class="r">{{ $m($r['estoque']) }}</td></tr>
    <tr><td>Contas a receber <span class="muted">({{ count($r['receber']) }})</span></td><td class="r">{{ $m($r['a_receber']) }}</td></tr>
    @if($r['extras_receber'])<tr><td>Extras a receber (informados)</td><td class="r">{{ $m($r['extras_receber']) }}</td></tr>@endif
    <tr><td>Pedidos de compra a caminho <span class="muted">(já pagos)</span></td><td class="r">{{ $m($r['a_caminho']) }}</td></tr>
    <tr><td>Pendências com fornecedor</td><td class="r">{{ $m($r['pend_total']) }}</td></tr>
    <tr><td>A pagar
        <div class="muted">contas a pagar em aberto {{ $m($r['a_pagar_contas']) }} + sócios {{ $m($r['socios_a_pagar']) }}{{ $r['extras_pagar'] ? ' + extras ' . $m($r['extras_pagar']) : '' }}</div></td>
        <td class="r neg">− {{ $m($r['a_pagar']) }}</td></tr>
    <tr class="total"><td>Total da loja</td><td class="r">{{ $m($r['total_loja']) }}</td></tr>
</table>
<div class="muted" style="margin-top:3px">Saldo de abertura do mês: {{ $m($r['saldo_abertura']) }}.</div>

@if(count($r['pagar']) || count($r['receber']))
<div style="margin-top:6px">
    @if(count($r['receber']))
    <div class="col">
        <h2>Contas a receber</h2>
        <table class="lista">@foreach($r['receber'] as $x)<tr><td>{{ $x['nome'] }}</td><td class="r">{{ $m($x['valor']) }}</td></tr>@endforeach</table>
    </div>
    @endif
    @if(count($r['pagar']))
    <div class="col" style="margin-left:1.5%">
        <h2>Contas a pagar em aberto</h2>
        <table class="lista">@foreach($r['pagar'] as $x)<tr><td class="muted" style="width:34px">{{ $x['vence'] }}</td><td>{{ $x['nome'] }}</td><td class="r">{{ $m($x['valor']) }}</td></tr>@endforeach</table>
    </div>
    @endif
</div>
@endif
</body>
</html>
