@extends('default.layout',['title' => 'Contas a Pagar'])
@section('content')
<div class="page-content">
    <div class="card ">
        <div class="card-body p-4">
            <div class="page-breadcrumb d-sm-flex align-items-center mb-3">
                <div class="ms-auto">
                    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modal-nova-conta-pagar">
                        <i class="bx bx-plus"></i> Nova conta
                    </button>
                </div>
            </div>
            <div class="col">
                <h6 class="mb-0 text-uppercase">Contas a pagar</h6>
                {!!Form::open()
                ->fill(request()
                ->all())
                ->get() !!}
                <div class="row">
                    <div class="col-md-3">
                        {!!Form::select('fornecedor_id', 'Fornecedor')
                        ->attrs(['class' => 'select2'])
                        !!}
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="filtro-categoria">Categoria</label>
                        <select name="categoria_id" id="filtro-categoria" class="form-select" onchange="this.form.submit()">
                            <option value="">Todas</option>
                            @foreach($categorias as $cat)
                            <option value="{{ $cat->id }}" @selected(request('categoria_id') == $cat->id)>{{ $cat->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if(\App\Http\Controllers\ContaPagarController::temDespesa())
                    <div class="col-md-2">
                        <label class="form-label" for="filtro-despesa">Despesa</label>
                        <select name="despesa" id="filtro-despesa" class="form-select" onchange="this.form.submit()">
                            <option value="">Todas</option>
                            <option value="1" @selected(request('despesa') === '1')>Entra como despesa</option>
                            <option value="0" @selected(request('despesa') === '0')>Fora da despesa</option>
                        </select>
                    </div>
                    @endif
                    <div class="col-md-2">
                        {!!Form::select('type_search', 'Tipo de pesquisa',
                        [
                        'created_at' => 'Data de cadastro',
                        'data_vencimento' => 'Data de vencimento',
                        'data_pagamento' => 'Data de pagamento',
                        ])->attrs(['class' => 'form-select'])
                        !!}
                    </div>

                    <div class="col-md-2">
                        {!!Form::date('start_date', 'Data inicial')
                        !!}
                    </div>
                    <div class="col-md-2">
                        {!!Form::date('end_date', 'Data final')
                        !!}
                    </div>
                    <div class="col-md-2">
                        {!!Form::select('status', 'Estado',
                        [
                        '' => 'Todos',
                        '1' => 'Pago',
                        '0' => 'Pendente',
                        ])->attrs(['class' => 'form-select'])
                        !!}
                    </div>

                    <div class="mt-3">
                        @if(empresaComFilial())
                        {!! __view_locais_select_filtro("Local", isset($filial_id) ? $filial_id : '') !!}
                        @endif
                    </div>

                    <div class="col-md-4 text-left ">
                        <br>
                        <button class="btn btn-primary" type="submit"> <i class="bx bx-search"></i>Pesquisar</button>
                        <a id="clear-filter" class="btn btn-danger" href="{{ route('conta-pagar.index') }}"><i class="bx bx-eraser"></i> Limpar</a>
                    </div>
                </div>
                {!!Form::close()!!}
                <hr />
                {{-- perda (quebrado/faltando): quita sem saída de dinheiro no extrato --}}
                <form method="post" action="{{ route('conta-pagar.baixar-perda') }}" id="form-perda" class="d-flex flex-wrap align-items-center gap-2 mb-2"
                      onsubmit="return confirm('Baixar as contas selecionadas como PERDA? Elas ficam quitadas sem nenhuma saída no extrato.');">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm" id="btn-perda" disabled>
                        <i class="bx bx-minus-circle"></i> Baixar como perda (<span id="qtd-perda">0</span>)
                    </button>
                    <span class="small text-muted">Para perfume quebrado/faltando: some de "A pagar" sem lançar saída no extrato. A despesa continua no fechamento do mês.</span>
                </form>
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table mb-0 table-striped">
                                <thead class="">
                                    <tr>
                                        <th style="width:30px"><input type="checkbox" class="form-check-input" id="perda-todos" title="Selecionar todas em aberto"></th>
                                        <th width="">Descrição</th>
                                        <th width="">Categoria</th>
                                        @if(empresaComFilial())
                                        <th><span style="width: 150px;">Local</span></th>
                                        @endif
                                        <th width="">Valor integral</th>
                                        <th width="">Valor pago</th>
                                        <th width="">Data de cadastro</th>
                                        <th width="">Data de vencimento</th>
                                        <th width="">Data de pagamento</th>
                                        <th width="">Estado</th>
                                        <th>Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($data as $item)
                                    <tr>
                                        <td>
                                            @if(!$item->status && (float) $item->valor_pago <= 0)
                                            <input type="checkbox" class="form-check-input chk-perda" name="ids[]" value="{{ $item->id }}" form="form-perda">
                                            @endif
                                        </td>
                                        <td style="min-width:220px;white-space:normal">
                                            <div class="fw-semibold">{{ $item->referencia ?: '—' }}</div>
                                            @if($item->fornecedor)<div class="small text-muted">{{ $item->fornecedor->razao_social }}</div>@endif
                                            @if(\App\Http\Controllers\ContaPagarController::temDespesa() && !$item->despesa)<span class="badge rounded-pill text-bg-light border" title="Não entra como despesa no fechamento do mês">fora da despesa</span>@endif
                                        </td>
                                        <td>{{ optional($item->categoria)->nome ?? '--' }}</td>
                                        @if(empresaComFilial())
                                        <td>
                                            {{ $item->filial_id ? $item->filial->descricao : 'Matriz' }}
                                        </td>
                                        @endif
                                        <td>{{ __moeda($item->valor_integral) }}</td>
                                        <td>{{ __moeda($item->valor_pago) }}</td>
                                        <td>{{ __data_pt($item->created_at) }}</td>
                                        <td>{{ __data_pt($item->data_vencimento, false) }}</td>
                                        <td>{{ $item->status ? __data_pt($item->data_pagamento, false) : '--' }}</td>
                                        <td>
                                            @if($item->status && $item->tipo_pagamento === \App\Http\Controllers\ContaPagarController::PERDA)
                                            <span class="badge bg-secondary">Perda (sem caixa)</span>
                                            @elseif($item->status)
                                            <span class="badge bg-success">Pago</span>
                                            @elseif((float) $item->valor_pago > 0)
                                            <span class="badge bg-info">Parcial</span>
                                            <div class="small text-muted">falta R$ {{ __moeda(max(0, $item->valor_integral - $item->valor_pago)) }}</div>
                                            @elseif($item->data_vencimento < date('Y-m-d'))
                                            <span class="badge bg-danger">Vencida</span>
                                            @else
                                            <span class="badge bg-warning">Pendente</span>
                                            @endif
                                        </td>
                                        <td>
                                            <form action="{{ route('conta-pagar.destroy', $item->id) }}" method="post" id="form-{{$item->id}}">
                                                @method('delete')
                                                @if($item->status && $item->tipo_pagamento === \App\Http\Controllers\ContaPagarController::PERDA)
                                                <button type="submit" form="form-desfazer-{{ $item->id }}" title="Desfazer a baixa como perda" class="btn btn-light btn-sm">
                                                    <i class="bx bx-undo"></i>
                                                </button>
                                                @elseif($item->status)
                                                <a title="Ver pagamentos" href="{{ route('conta-pagar.pay', $item) }}" class="btn btn-light btn-sm">
                                                    <i class="bx bx-receipt"></i>
                                                </a>
                                                @endif
                                                @if(!$item->status)
                                                <a title="Editar" href="{{ route('conta-pagar.edit', $item) }}" class="btn btn-warning btn-sm text-white">
                                                    <i class="bx bx-edit"></i>
                                                </a>
                                                <a title="Pagar conta" href="{{ route('conta-pagar.pay', $item) }}" class="btn btn-success btn-sm text-white">
                                                    <i class="bx bx-dollar"></i>
                                                </a>
                                                @csrf
                                                <button type="button" class="btn btn-delete btn-sm btn-danger">
                                                    <i class="bx bx-trash"></i>
                                                </button>
                                                @endif
                                            </form>
                                            @if($item->status && $item->tipo_pagamento === \App\Http\Controllers\ContaPagarController::PERDA)
                                            <form action="{{ route('conta-pagar.desfazer-perda', $item->id) }}" method="post" id="form-desfazer-{{ $item->id }}" class="d-none"
                                                  onsubmit="return confirm('Desfazer a baixa como perda? A conta volta para em aberto.');">@csrf</form>
                                            @endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="11" class="text-center">Nada encontrado</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            {!! $data->appends(request()->all())->links() !!}
        </div>
    </div>
</div>

<div class="modal fade" id="modal-nova-conta-pagar" tabindex="-1" aria-hidden="true" aria-labelledby="ncp-titulo">
    <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title" id="ncp-titulo">Nova conta a pagar</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button></div>
        @include('conta_pagar._nova')
    </div></div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var chks = Array.prototype.slice.call(document.querySelectorAll('.chk-perda'));
    var todos = document.getElementById('perda-todos');
    var btn = document.getElementById('btn-perda');
    var qtd = document.getElementById('qtd-perda');
    function contar() {
        var n = chks.filter(function (c) { return c.checked; }).length;
        qtd.textContent = n;
        btn.disabled = n === 0;
    }
    chks.forEach(function (c) { c.addEventListener('change', contar); });
    if (todos) todos.addEventListener('change', function () { chks.forEach(function (c) { c.checked = todos.checked; }); contar(); });
});
</script>
@if($errors->any() || old('referencia'))
<script>
document.addEventListener('DOMContentLoaded', function () {
    var m = document.getElementById('modal-nova-conta-pagar');
    m.querySelector('form').dataset.manter = '1';
    bootstrap.Modal.getOrCreateInstance(m).show();
});
</script>
@endif
@endsection
