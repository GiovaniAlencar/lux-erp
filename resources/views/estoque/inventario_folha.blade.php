@php $qt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ','); $porPagina = request()->boolean('por_pagina'); @endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>Inventário {{ date('d/m/Y') }}</title>
<style>
    @page { size: A4 landscape; margin: 7mm 7mm 8mm; }
    * { box-sizing: border-box; }
    body { font-family: Arial, Helvetica, sans-serif; font-size: 10px; color: #111; margin: 0; }
    .filtros { background: #f5f3ee; border-bottom: 1px solid #ddd; padding: 12px 16px; font-size: 13px; }
    .filtros .cats { columns: 4; margin: 8px 0; }
    .filtros label { display: block; margin: 2px 0; }
    .filtros button { padding: 7px 14px; font-size: 13px; margin-right: 6px; cursor: pointer; }
    .cab { display: flex; justify-content: space-between; font-size: 10px; border-bottom: 2px solid #111; padding: 2px 0 3px; margin-bottom: 4px; }
    .cat { margin-bottom: 6px; }
    .cat.nova { page-break-before: always; }
    .cat h2 { font-size: 11.5px; margin: 4px 0 2px; padding: 2px 4px; background: #e9e9e9; text-transform: uppercase; break-after: avoid; page-break-after: avoid; }
    .lista { column-count: 2; column-gap: 8mm; column-rule: 1px solid #bbb; }
    .ln { display: flex; align-items: center; height: 18px; border-bottom: 1px solid #d0d0d0; break-inside: avoid; page-break-inside: avoid; }
    .ln.tit { height: 13px; font-size: 7.5px; text-transform: uppercase; color: #444; border-bottom: 1px solid #111; column-span: none; }
    .cod { width: 34px; flex: none; font-family: monospace; font-size: 9.5px; }
    .nome { flex: 1; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; padding-right: 3px; font-size: 9.5px; }
    .est { width: 30px; flex: none; text-align: center; font-weight: bold; }
    .q { width: 32px; flex: none; text-align: center; }
    .q span { display: inline-block; width: 28px; height: 14px; border: 1.2px solid #333; border-radius: 2px; vertical-align: middle; }
    @media print { .filtros { display: none; } }
</style>
</head>
<body>
<form class="filtros" method="get">
    <b>Folha de inventário</b> — escolha as categorias (nenhuma marcada = todas), clique em Gerar e depois em Imprimir (paisagem, 2 colunas por folha).
    <div class="cats">
        @foreach($cats as $c)
            <label><input type="checkbox" name="categoria[]" value="{{ $c->id }}" @checked(in_array($c->id, $escolhidas, true))> {{ $c->nome }}</label>
        @endforeach
    </div>
    <label><input type="checkbox" name="zerados" value="1" @checked($zerados)> Incluir produtos com estoque zerado</label>
    <label><input type="checkbox" name="por_pagina" value="1" @checked($porPagina)> Cada categoria numa folha nova (gasta mais papel; bom para dividir entre pessoas)</label>
    <div style="margin-top:8px">
        <button type="submit" name="gerar" value="1">Gerar</button>
        @if($gerar)<button type="button" onclick="window.print()">Imprimir</button> <span>{{ $grupos->flatten(1)->count() }} produto(s) em {{ $grupos->count() }} categoria(s)</span>@endif
    </div>
</form>

@if($gerar)
    <div class="cab"><b>INVENTÁRIO · {{ date('d/m/Y') }}</b><span>Contado por: ____________________ &nbsp; Conferido por: ____________________</span></div>
    @forelse($grupos as $cat => $itens)
        <div class="cat {{ $porPagina && !$loop->first ? 'nova' : '' }}">
            <h2>{{ $cat }} <span style="font-weight:normal;text-transform:none">· {{ $itens->count() }} produto(s)</span></h2>
            <div class="lista">
                <div class="ln tit"><span class="cod">Cód.</span><span class="nome">Descrição</span><span class="est">Sist.</span><span class="q">1ª</span><span class="q">2ª</span><span class="q">3ª</span><span class="q">4ª</span></div>
                @foreach($itens as $p)
                    <div class="ln"><span class="cod">{{ $p->id }}</span><span class="nome" title="{{ $p->nome }}">{{ $p->nome }}</span><span class="est">{{ $qt($p->estoque) }}</span><span class="q"><span></span></span><span class="q"><span></span></span><span class="q"><span></span></span><span class="q"><span></span></span></div>
                @endforeach
            </div>
        </div>
    @empty
        <p style="padding:16px">Nenhum produto com esses filtros.</p>
    @endforelse
@endif
</body>
</html>
