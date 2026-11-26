@extends('conferencia.layout')
@section('titulo', 'Pedido #' . $venda->id)

@section('estilo')
<style>
    .progresso { height: 8px; background: #2a2a2e; }
    .progresso > div { height: 100%; background: #22C55E; width: 0; transition: width .2s; }
    .item { display: flex; align-items: center; gap: 1rem; background: #fff; border: 2px solid var(--lux-linha); border-radius: 1.1rem; padding: .75rem; cursor: pointer; }
    .item:active { transform: scale(.99); }
    .item .foto { width: 110px; height: 110px; flex: 0 0 110px; border-radius: .8rem; background: #F7F5F0; display: flex; align-items: center; justify-content: center; overflow: hidden; }
    .item .foto img { width: 100%; height: 100%; object-fit: contain; }
    .item .foto i { font-size: 2.5rem; color: #c8c2b6; }
    .item .nome { font-weight: 700; font-size: 1.05rem; line-height: 1.25; text-transform: uppercase; }
    .item .qtd { flex: 0 0 auto; text-align: center; min-width: 92px; }
    .item .qtd .n { font-size: 2.6rem; font-weight: 800; line-height: 1; }
    .item .qtd .n.varios { color: #B45309; }
    .item .check { flex: 0 0 56px; height: 56px; border-radius: 50%; border: 3px solid #d6d0c4; display: flex; align-items: center; justify-content: center; font-size: 2rem; color: transparent; }
    .item.ok { border-color: #22C55E; background: #F0FDF4; }
    .item.ok .check { background: #22C55E; border-color: #22C55E; color: #fff; }
    .item.ok .foto img { opacity: .55; }
    .rodape { position: sticky; bottom: 0; background: #fff; border-top: 1px solid var(--lux-linha); z-index: 20; }
    .bloqueio { position: fixed; inset: 0; background: rgba(11,11,12,.88); z-index: 50; display: none; align-items: center; justify-content: center; padding: 2rem; }
    .bloqueio.on { display: flex; }
    @media (max-width: 600px) {
        .item .foto { width: 80px; height: 80px; flex-basis: 80px; }
        .item .qtd .n { font-size: 2rem; }
        .item .check { flex-basis: 46px; height: 46px; font-size: 1.6rem; }
    }
</style>
@endsection

@section('conteudo')
<header class="topo">
    <div class="px-3 py-2 d-flex align-items-center gap-3">
        <a href="{{ route('conferencia.index') }}" class="fs-2" aria-label="Voltar"><i class="bi bi-chevron-left"></i></a>
        <div class="flex-grow-1 min-w-0">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="fs-4 fw-bold">Pedido #{{ $venda->id }}</span>
                <span class="badge bg-light text-dark fs-6">versão {{ $versao }}</span>
            </div>
            <div class="small text-white-50 text-truncate">{{ $cliente ?: '—' }}</div>
        </div>
        <div class="text-end">
            <div class="fs-3 fw-bold"><span id="feitos">0</span>/{{ $itens->count() }}</div>
            <div class="small text-white-50">conferidos</div>
        </div>
    </div>
    <div class="progresso"><div id="barra"></div></div>
</header>

<main class="container-fluid py-3" style="max-width: 1100px">
    @if($venda->status_pedido === 'alteracao_pendente')
        <div class="alert alert-warning fw-semibold">
            <i class="bi bi-exclamation-triangle-fill"></i> Este pedido foi alterado depois da separação. Confira tudo de novo pela versão {{ $versao }}.
        </div>
    @endif
    @if(trim((string) $venda->observacao) !== '')
        <div class="alert alert-secondary"><strong>Observação do pedido:</strong> {{ $venda->observacao }}</div>
    @endif

    <p class="text-muted small mb-2">Toque em cada produto depois de conferir a quantidade.
        <button type="button" class="btn btn-link btn-sm p-0 align-baseline" id="marcar-todos">marcar todos</button> ·
        <button type="button" class="btn btn-link btn-sm p-0 align-baseline" id="limpar">limpar</button>
    </p>

    <div class="d-flex flex-column gap-2 user-select-none" id="itens">
        @foreach($itens as $it)
            <div class="item" data-id="{{ $it['id'] }}" data-nome="{{ $it['qtd'] }}x {{ $it['nome'] }}" role="checkbox" aria-checked="false" tabindex="0">
                <div class="foto">
                    @if($it['foto'])
                        <img src="{{ $it['foto'] }}" alt="" loading="lazy" onerror="this.replaceWith(Object.assign(document.createElement('i'),{className:'bi bi-image'}))">
                    @else
                        <i class="bi bi-image"></i>
                    @endif
                </div>
                <div class="flex-grow-1 min-w-0">
                    <div class="nome">{{ $it['nome'] }}</div>
                    @if($it['categoria'] !== '')<div class="text-muted small mt-1">{{ $it['categoria'] }}</div>@endif
                </div>
                <div class="qtd">
                    <div class="n {{ $it['qtd'] > 1 ? 'varios' : '' }}">{{ is_float($it['qtd']) ? number_format($it['qtd'], 3, ',', '') : $it['qtd'] }}</div>
                    <div class="small text-muted">{{ $it['qtd'] == 1 ? 'unidade' : 'unidades' }}</div>
                </div>
                <div class="check"><i class="bi bi-check-lg"></i></div>
            </div>
        @endforeach
    </div>
</main>

<div class="rodape px-3 py-3">
    <div class="d-flex gap-2" style="max-width: 1100px; margin: 0 auto">
        <button type="button" class="btn btn-outline-danger btn-lg" data-bs-toggle="modal" data-bs-target="#modalDiv">
            <i class="bi bi-exclamation-octagon"></i> <span class="d-none d-sm-inline">Divergência</span>
        </button>
        <button type="button" class="btn btn-success btn-lg flex-grow-1 fw-bold" id="btn-conferido" disabled>
            <i class="bi bi-box-seam"></i> Conferido: liberar para embalar
        </button>
    </div>
</div>

{{-- Divergência --}}
<div class="modal fade" id="modalDiv" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 1.1rem">
            <div class="modal-header">
                <h5 class="modal-title">O que está diferente?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                <textarea class="form-control fs-5" id="obs" rows="3" maxlength="500" placeholder="Ex.: faltou 1 Asad; veio Yara rosa no lugar do lilás"></textarea>
                <div class="small text-muted mt-2" id="nao-conferidos"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-lg" data-bs-dismiss="modal">Voltar</button>
                <button type="button" class="btn btn-danger btn-lg" id="btn-div">Registrar divergência</button>
            </div>
        </div>
    </div>
</div>

{{-- pedido mudou enquanto conferia --}}
<div class="bloqueio" id="bloqueio">
    <div class="bg-white rounded-4 p-4 text-center" style="max-width: 480px">
        <i class="bi bi-arrow-repeat text-warning" style="font-size: 3.5rem"></i>
        <h4 class="mt-2" id="bloqueio-titulo">O pedido foi alterado</h4>
        <p class="text-muted" id="bloqueio-texto"></p>
        <button type="button" class="btn btn-dark btn-lg w-100" id="bloqueio-btn" onclick="location.reload()">Recarregar</button>
    </div>
</div>

<div class="toast-container position-fixed top-0 start-50 translate-middle-x p-3" style="z-index: 60">
    <div class="toast align-items-center border-0" id="toast" role="alert"><div class="d-flex"><div class="toast-body fs-6" id="toast-txt"></div></div></div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(() => {
    const VENDA = {{ (int) $venda->id }};
    const VERSAO = {{ (int) $versao }};
    const URL_CONFERIR = @json(route('conferencia.conferir', $venda->id));
    const URL_DIV = @json(route('conferencia.divergencia', $venda->id));
    const URL_ESTADO = @json(route('conferencia.estado', $venda->id));
    const URL_LISTA = @json(route('conferencia.index'));
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    const CHAVE = `lux-conf-${VENDA}-v${VERSAO}`; // marcações sobrevivem a recarregar a página (mesma versão)
    const itens = [...document.querySelectorAll('.item')];
    const btn = document.getElementById('btn-conferido');

    let marcados = new Set();
    try { marcados = new Set(JSON.parse(localStorage.getItem(CHAVE) || '[]')); } catch (e) {}

    function salvar() { try { localStorage.setItem(CHAVE, JSON.stringify([...marcados])); } catch (e) {} }
    function pintar() {
        itens.forEach((el) => {
            const ok = marcados.has(el.dataset.id);
            el.classList.toggle('ok', ok);
            el.setAttribute('aria-checked', ok ? 'true' : 'false');
        });
        const n = itens.filter((el) => marcados.has(el.dataset.id)).length;
        document.getElementById('feitos').textContent = n;
        document.getElementById('barra').style.width = (itens.length ? (n / itens.length) * 100 : 0) + '%';
        btn.disabled = n !== itens.length || itens.length === 0;
    }
    function alternar(el) {
        const id = el.dataset.id;
        marcados.has(id) ? marcados.delete(id) : marcados.add(id);
        if (navigator.vibrate) navigator.vibrate(15);
        salvar(); pintar();
    }
    itens.forEach((el) => {
        el.addEventListener('click', () => alternar(el));
        el.addEventListener('keydown', (e) => { if (e.key === ' ' || e.key === 'Enter') { e.preventDefault(); alternar(el); } });
    });
    document.getElementById('marcar-todos').addEventListener('click', () => { itens.forEach((el) => marcados.add(el.dataset.id)); salvar(); pintar(); });
    document.getElementById('limpar').addEventListener('click', () => { marcados.clear(); salvar(); pintar(); });
    pintar();

    function aviso(txt, cor) {
        const t = document.getElementById('toast');
        t.className = `toast align-items-center border-0 text-white bg-${cor}`;
        document.getElementById('toast-txt').textContent = txt;
        bootstrap.Toast.getOrCreateInstance(t, { delay: 3500 }).show();
    }
    async function enviar(url, corpo) {
        const r = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
            credentials: 'same-origin',
            body: JSON.stringify(corpo),
        });
        let d = {};
        try { d = await r.json(); } catch (e) {}
        if (!r.ok) throw new Error(d.message || 'Não foi possível salvar. Tente de novo.');
        return d;
    }
    function bloquear(titulo, texto, botao, acao) {
        document.getElementById('bloqueio-titulo').textContent = titulo;
        document.getElementById('bloqueio-texto').textContent = texto;
        const b = document.getElementById('bloqueio-btn');
        b.textContent = botao;
        b.onclick = acao;
        document.getElementById('bloqueio').classList.add('on');
    }

    btn.addEventListener('click', async () => {
        btn.disabled = true;
        try {
            const d = await enviar(URL_CONFERIR, { versao: VERSAO });
            try { localStorage.removeItem(CHAVE); } catch (e) {}
            aviso(d.message, 'success');
            setTimeout(() => { location.href = URL_LISTA; }, 1200);
        } catch (e) {
            bloquear('Não deu para concluir', e.message, 'Recarregar', () => location.reload());
        }
    });

    const modal = document.getElementById('modalDiv');
    modal.addEventListener('show.bs.modal', () => {
        const falta = itens.filter((el) => !marcados.has(el.dataset.id)).map((el) => el.dataset.nome);
        document.getElementById('nao-conferidos').textContent = falta.length ? `Não conferidos: ${falta.join('; ')}` : '';
    });
    document.getElementById('btn-div').addEventListener('click', async () => {
        const obs = document.getElementById('obs').value.trim();
        const pendentes = itens.filter((el) => !marcados.has(el.dataset.id)).map((el) => el.dataset.nome);
        try {
            const d = await enviar(URL_DIV, { versao: VERSAO, observacao: obs, pendentes });
            bootstrap.Modal.getInstance(modal).hide();
            aviso(d.message, 'warning');
        } catch (e) {
            aviso(e.message, 'danger');
        }
    });

    // pedido mudou enquanto a tela estava aberta?
    setInterval(async () => {
        try {
            const r = await fetch(URL_ESTADO, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin', cache: 'no-store' });
            if (!r.ok) return;
            const d = await r.json();
            if (!d.conferivel) {
                bloquear('Pedido não está mais na conferência', 'Ele mudou de status no sistema (pode ter sido conferido em outro aparelho).', 'Voltar para a lista', () => { location.href = URL_LISTA; });
            } else if (d.versao !== VERSAO) {
                bloquear('O pedido foi alterado', `Agora é a versão ${d.versao}. Recarregue para conferir os itens atualizados.`, 'Recarregar', () => location.reload());
            }
        } catch (e) {}
    }, 20000);
})();
</script>
@endsection
