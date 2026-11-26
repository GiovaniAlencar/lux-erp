@extends('conferencia.layout')
@section('titulo', 'Conferência')

@section('estilo')
<style>
    .card-pedido { border: 2px solid var(--lux-linha); border-radius: 1.1rem; background: #fff; transition: transform .08s; }
    .card-pedido:active { transform: scale(.98); }
    .card-pedido.alteracao { border-color: #F59E0B; background: #FFFBEB; }
    .num { font-size: 1.9rem; font-weight: 800; line-height: 1; }
    .busca { font-size: 1.2rem; border-radius: .9rem; padding: .8rem 1rem; }
</style>
@endsection

@section('conteudo')
<header class="topo px-3 py-3 d-flex align-items-center gap-3">
    <div class="flex-grow-1">
        <div class="marca">LUX · CONFERÊNCIA</div>
        <div class="fw-semibold">Pedidos separados esperando conferência</div>
    </div>
    <span class="badge rounded-pill bg-light text-dark fs-6" id="qtd">{{ $vendas->count() }}</span>
    <button type="button" class="btn btn-link fs-3 p-0" onclick="location.reload()" aria-label="Atualizar"><i class="bi bi-arrow-clockwise"></i></button>
</header>

<main class="container-fluid py-3" style="max-width: 1100px">
    @if(session('flash_erro'))
        <div class="alert alert-warning">{{ session('flash_erro') }}</div>
    @endif
    @if(session('flash_sucesso'))
        <div class="alert alert-success">{{ session('flash_sucesso') }}</div>
    @endif

    <input type="search" inputmode="numeric" class="form-control busca mb-3" id="busca" placeholder="Número do pedido ou cliente" autocomplete="off">

    @if($vendas->isEmpty())
        <div class="text-center text-muted py-5">
            <i class="bi bi-check2-circle" style="font-size: 4rem"></i>
            <p class="fs-5 mt-2 mb-0">Nada para conferir agora.</p>
            <p class="small">A lista atualiza sozinha.</p>
        </div>
    @endif

    <div class="row g-3" id="lista">
        @foreach($vendas as $v)
            @php
                $cliente = $v->cliente ? (trim((string) $v->cliente->nome_fantasia) ?: (string) $v->cliente->razao_social) : '';
                $un = (float) ($v->itens_sum_quantidade ?? 0);
                $alteracao = $v->status_pedido === 'alteracao_pendente';
            @endphp
            <div class="col-12 col-md-6 item-lista" data-busca="{{ mb_strtolower($v->id . ' ' . $cliente) }}">
                <a href="{{ route('conferencia.show', $v->id) }}" class="card-pedido {{ $alteracao ? 'alteracao' : '' }} d-block p-3 text-decoration-none text-dark">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div class="num">#{{ $v->id }}</div>
                        <div class="text-end">
                            <span class="badge bg-dark">versão {{ (int) ($v->versao_pedido ?: 1) }}</span>
                            @if($alteracao)
                                <div><span class="badge bg-warning text-dark mt-1">Alterado: conferir de novo</span></div>
                            @endif
                        </div>
                    </div>
                    <div class="fw-semibold mt-2 text-truncate">{{ $cliente ?: '—' }}</div>
                    <div class="text-muted small mt-1">
                        {{ $v->itens_count }} {{ $v->itens_count == 1 ? 'item' : 'itens' }} ·
                        {{ rtrim(rtrim(number_format($un, 3, ',', ''), '0'), ',') }} un.
                        @if($v->ficha_impressa_em) · ficha impressa {{ $v->ficha_impressa_em->format('d/m H:i') }} @endif
                    </div>
                </a>
            </div>
        @endforeach
    </div>
</main>
@endsection

@section('scripts')
<script>
    // filtro rápido
    const busca = document.getElementById('busca');
    busca.addEventListener('input', () => {
        const q = busca.value.trim().toLowerCase();
        document.querySelectorAll('.item-lista').forEach((el) => {
            el.style.display = !q || el.dataset.busca.includes(q) ? '' : 'none';
        });
    });
    // atualiza a lista a cada 30 s (se não estiver digitando)
    setInterval(() => { if (!busca.value) location.reload(); }, 30000);
</script>
@endsection
