@php $qt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ','); @endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>Inventário {{ date('d/m/Y') }}</title>
<style>
    @page { size: A4 portrait; margin: 10mm 9mm 12mm; }
    * { box-sizing: border-box; }
    body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #111; margin: 0; }
    .filtros { background: #f5f3ee; border-bottom: 1px solid #ddd; padding: 12px 16px; font-size: 13px; }
    .filtros .cats { columns: 3; margin: 8px 0; }
    .filtros label { display: block; margin: 2px 0; }
    .filtros button { padding: 7px 14px; font-size: 13px; margin-right: 6px; cursor: pointer; }
    .folha { padding: 0 4px; }
    .cat { page-break-before: always; }
    .cat:first-of-type { page-break-before: auto; }
    .topo { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 2px solid #111; padding: 6px 0 4px; margin-bottom: 4px; }
    .topo h2 { font-size: 15px; margin: 0; text-transform: uppercase; }
    .topo .info { font-size: 10px; text-align: right; }
    table { width: 100%; border-collapse: collapse; }
    thead { display: table-header-group; }
    th { font-size: 9.5px; text-transform: uppercase; text-align: left; border-bottom: 1.5px solid #111; padding: 4px 3px; }
    td { border-bottom: 1px solid #ccc; padding: 0 3px; height: 26px; vertical-align: middle; }
    tr { page-break-inside: avoid; }
    .cod { width: 46px; font-family: monospace; font-size: 10.5px; }
    .est { width: 48px; text-align: center; font-weight: bold; }
    .q { width: 46px; text-align: center; padding: 2px 3px; }
    .q span { display: inline-block; width: 40px; height: 21px; border: 1.3px solid #333; border-radius: 2px; }
    th.q { font-size: 8.5px; }
    .nome { font-size: 11px; }
    .assin { margin-top: 10px; font-size: 10.5px; display: flex; gap: 30px; }
    .assin div { flex: 1; border-top: 1px solid #333; padding-top: 3px; }
    @media print { .filtros { display: none; } }
</style>
</head>
<body>
<form class="filtros" method="get">
    <b>Folha de inventário</b> — escolha as categorias (nenhuma marcada = todas) e clique em Gerar; depois Imprimir. Cada categoria começa numa página nova.
    <div class="cats">
        @foreach($cats as $c)
            <label><input type="checkbox" name="categoria[]" value="{{ $c->id }}" @checked(in_array($c->id, $escolhidas, true))> {{ $c->nome }}</label>
        @endforeach
    </div>
    <label><input type="checkbox" name="zerados" value="1" @checked($zerados)> Incluir produtos com estoque zerado</label>
    <div style="margin-top:8px">
        <button type="submit" name="gerar" value="1">Gerar</button>
        @if($gerar)<button type="button" onclick="window.print()">Imprimir</button> <span>{{ $grupos->flatten(1)->count() }} produto(s) em {{ $grupos->count() }} categoria(s)</span>@endif
    </div>
</form>

@if($gerar)
<div class="folha">
    @forelse($grupos as $cat => $itens)
        <div class="cat">
            <div class="topo">
                <h2>{{ $cat }}</h2>
                <div class="info">Inventário · {{ date('d/m/Y') }} · {{ $itens->count() }} produto(s)<br>Contado por: ______________________</div>
            </div>
            <table>
                <thead><tr><th class="cod">Código</th><th>Descrição</th><th class="est">Sistema</th><th class="q">1ª</th><th class="q">2ª</th><th class="q">3ª</th><th class="q">4ª</th></tr></thead>
                <tbody>
                @foreach($itens as $p)
                    <tr>
                        <td class="cod">{{ $p->id }}</td>
                        <td class="nome">{{ $p->nome }}</td>
                        <td class="est">{{ $qt($p->estoque) }}</td>
                        <td class="q"><span></span></td><td class="q"><span></span></td><td class="q"><span></span></td><td class="q"><span></span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <div class="assin"><div>Conferido por</div><div>Data / hora</div></div>
        </div>
    @empty
        <p style="padding:16px">Nenhum produto com esses filtros.</p>
    @endforelse
</div>
@endif
</body>
</html>
