<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pagamento do pedido #{{ $pedido['id'] }} · NiceStore</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/checkout.css') }}">
<link rel="stylesheet" href="{{ asset('css/pagamento.css') }}">
</head>
<body>
<header>
  <div class="wrap nav">
    <a class="logo" data-home href="#">
      <div class="logo-mark">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 20A7 7 0 0 1 4 13c0-5 4-9 16-9 0 12-4 16-9 16z"/><path d="M4 21c3-6 6-9 11-12"/></svg>
      </div>
      <span>Nice <em>Store</em></span>
    </a>
    <span class="secure"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="3"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg> Pagamento seguro</span>
  </div>
</header>
<main class="wrap" id="app"></main>
<footer>© 2026 NiceStore · Delciane Pinheiro</footer>
<div class="toast" id="toast"></div>

<script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.js"></script>
<script>
    const PEDIDO     = {{ Illuminate\Support\Js::from($pedido) }};
    const STATUS_URL = "{{ route('pagamento.status', $pedido['pagamento']['id']) }}";
    const HOME_URL   = "{{ route('welcome') }}";

    @verbatim
const brl = n => Number(n).toLocaleString('pt-BR',{style:'currency',currency:'BRL'});
const $ = (s, r=document) => r.querySelector(s);
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

/* O pedido já foi criado: limpa o carrinho salvo no navegador */
try { localStorage.removeItem('aaMdsStore-cart'); localStorage.removeItem('nicestore-cart'); } catch(e){}

const PAID_STATUS    = ['pago','paga','aprovado','confirmado','paid','approved'];
const EXPIRED_STATUS = ['expirado','cancelado','recusado','falhou','expired','cancelled','canceled','failed'];
const kindOf = s => { s = String(s||'').toLowerCase();
  return PAID_STATUS.includes(s) ? 'paid' : EXPIRED_STATUS.includes(s) ? 'expired' : 'pending'; };

let state = kindOf(PEDIDO.pagamento.status);
const app = $('#app');

const I = {
  check: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5L20 7"/></svg>',
  bigCheck: '<svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5L20 7"/></svg>',
  clock: '<svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#d9485f" stroke-width="2.4" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>',
  clockS:'<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>',
};

/* ---------- QR Code a partir do pix_code ---------- */
function qrSvg(text){
  if(typeof qrcode !== 'function') return null;
  try {
    const qr = qrcode(0, 'M'); qr.addData(text); qr.make();
    const n = qr.getModuleCount(), m = 2; let d = '';
    for(let r=0;r<n;r++) for(let c=0;c<n;c++) if(qr.isDark(r,c)) d += `M${c+m} ${r+m}h1v1h-1z`;
    return `<svg viewBox="0 0 ${n+m*2} ${n+m*2}" shape-rendering="crispEdges" role="img" aria-label="QR Code PIX"><rect width="100%" height="100%" fill="#fff"/><path d="${d}" fill="#14261c"/></svg>`;
  } catch(e){ return null; }
}

/* ---------- Telas ---------- */
const stepper = done => `
  <div class="steps">
    <div class="step done"><i>${I.check}</i><span>Carrinho</span></div><div class="step-line done"></div>
    <div class="step done"><i>${I.check}</i><span>Dados</span></div><div class="step-line done"></div>
    <div class="step ${done?'done':'now'}"><i>${done?I.check:'3'}</i><span>Pagamento</span></div>
  </div>`;

const STATUS_LABEL = {pending:'Aguardando pagamento', paid:'Pagamento confirmado', expired:'Pagamento expirado'};
const TITLES = {
  pending:['Pague com PIX','Escaneie o QR Code ou copie o código para concluir seu pedido.'],
  paid:   ['Tudo certo!','Recebemos o seu pagamento. Seu pedido já está sendo preparado.'],
  expired:['Pagamento não concluído','Essa cobrança PIX não está mais disponível.'],
};

function cardPending(){
  const p = PEDIDO.pagamento, svg = qrSvg(p.pix_code);
  return `
    <h2>Escaneie o QR Code</h2>
    <p class="sub">Abra o app do seu banco e escolha pagar com PIX</p>
    <div class="qr-frame">
      <i class="corner c1"></i><i class="corner c2"></i><i class="corner c3"></i><i class="corner c4"></i>
      ${svg || '<div class="qr-fallback">Não foi possível exibir o QR Code.<br>Use o código copia e cola abaixo.</div>'}
    </div>
    ${p.expires_at ? `<span class="timer">${I.clockS} Expira em <span id="clock">--:--</span></span>` : ''}
    <div class="pg-amount">${brl(PEDIDO.total)}</div>
    <div class="copy-label">PIX copia e cola</div>
    <div class="copy-box pg">
      <input id="code" readonly value="${esc(p.pix_code)}" aria-label="Código PIX copia e cola">
      <button id="copy" type="button">Copiar código</button>
    </div>
    <div class="how">
      <b>Como pagar</b><br>
      1. Abra o app do seu banco e escolha PIX<br>
      2. Escaneie o QR Code ou use o copia e cola<br>
      3. Confirme o valor e finalize — a confirmação é automática
    </div>
    <div class="polling"><span class="spinner"></span> Verificando o pagamento automaticamente…</div>`;
}
function cardPaid(){
  const first = String(PEDIDO.cliente||'').split(' ')[0];
  return `
    <div class="result-ic paid">${I.bigCheck}</div>
    <h2>Pagamento confirmado! 🌿</h2>
    <p class="sub">Obrigado${first?`, ${esc(first)}`:''}! Seu pedido <b>#${esc(PEDIDO.id)}</b> foi aprovado.</p>
    <div class="pg-amount">${brl(PEDIDO.total)}</div>
    <div class="next"><b>E agora?</b><br>Vamos separar seus produtos com carinho e avisar você a cada novidade do pedido.</div>
    <a class="btn" href="${HOME_URL}">Continuar comprando</a>`;
}
function cardExpired(){
  return `
    <div class="result-ic expired">${I.clock}</div>
    <h2>Pagamento expirado</h2>
    <p class="sub">O código PIX do pedido <b>#${esc(PEDIDO.id)}</b> expirou ou foi cancelado.<br>Nenhum valor foi cobrado.</p>
    <a class="btn" href="${HOME_URL}">Voltar para a loja</a>`;
}

function render(){
  const [title, sub] = TITLES[state];
  const p = PEDIDO.pagamento;
  app.innerHTML = `
    ${stepper(state==='paid')}
    <div class="page-title">
      <div class="pg-title"><h1>${title}</h1><span class="status ${state}"><i class="dot"></i>${STATUS_LABEL[state]}</span></div>
      <p>${sub}</p>
    </div>
    <div class="layout">
      <section class="card pg-card" aria-live="polite">
        ${state==='pending' ? cardPending() : state==='paid' ? cardPaid() : cardExpired()}
      </section>

      <aside class="card summary">
        <h2>Resumo do pedido</h2>
        <div class="meta">
          <div><span>Pedido</span><b>#${esc(PEDIDO.id)}</b></div>
          <div><span>Cliente</span><b>${esc(PEDIDO.cliente)}</b></div>
          ${p.referencia ? `<div><span>Referência</span><b>${esc(p.referencia)}</b></div>` : ''}
        </div>
        <div class="items">
          ${PEDIDO.itens.map(it=>`
            <div class="item">
              <div class="thumb" style="background:${esc(it.bg||'#e9f6ef')}">${esc(it.emoji||'🛍️')}<b>${esc(it.qty)}</b></div>
              <div class="n">${esc(it.name)}<small>${esc(it.qty)} × ${brl(it.price)}</small></div>
              <div class="p">${brl(it.price*it.qty)}</div>
            </div>`).join('')}
        </div>
        <div class="totals">
          <div class="row total"><span>Total</span><span>${brl(PEDIDO.total)}</span></div>
        </div>
        <div class="trust">
          <span>🔒 Pagamento seguro</span><span>⚡ Confirmação automática</span>
        </div>
      </aside>
    </div>`;
  if(state==='pending') bindPending();
}

/* ---------- Interações ---------- */
let clockT;
function bindPending(){
  $('#copy').onclick = async ()=>{
    const code = PEDIDO.pagamento.pix_code, btn = $('#copy');
    let ok = false;
    try { await navigator.clipboard.writeText(code); ok = true; }
    catch(e){ try { const i=$('#code'); i.select(); ok = document.execCommand('copy'); } catch(_){} }
    btn.textContent = ok ? 'Copiado ✓' : 'Selecione e copie'; btn.classList.toggle('copied', ok);
    toast(ok ? 'Código PIX copiado!' : 'Selecione o código e copie');
    setTimeout(()=>{ btn.textContent='Copiar código'; btn.classList.remove('copied'); }, 2200);
  };
  $('#code').addEventListener('focus', e=>e.target.select());

  clearInterval(clockT);
  const exp = PEDIDO.pagamento.expires_at && new Date(PEDIDO.pagamento.expires_at).getTime();
  if(exp){
    const tick = ()=>{
      const left = Math.max(0, Math.floor((exp-Date.now())/1000)), c = $('#clock');
      if(c) c.textContent = String(Math.floor(left/60)).padStart(2,'0')+':'+String(left%60).padStart(2,'0');
      if(left<=0){ clearInterval(clockT); setState('expired'); }
    };
    tick(); clockT = setInterval(tick, 1000);
  }
}

function setState(next){
  if(state===next) return;
  state = next; clearInterval(clockT);
  if(next!=='pending') clearInterval(pollT);
  window.scrollTo({top:0, behavior:'smooth'});
  render();
}

/* Consulta o status no servidor a cada 5s enquanto estiver pendente */
let pollT;
async function poll(){
  try {
    const r = await fetch(STATUS_URL, {headers:{'Accept':'application/json'}, cache:'no-store'});
    if(!r.ok) return;
    const j = await r.json();
    setState(kindOf(j.status));
  } catch(e){ /* tenta de novo no próximo ciclo */ }
}
if(state==='pending' && typeof STATUS_URL !== 'undefined' && STATUS_URL){
  pollT = setInterval(poll, 5000);
  document.addEventListener('visibilitychange', ()=>{ if(!document.hidden && state==='pending') poll(); });
}

let tt;
function toast(msg){
  const t = $('#toast'); t.textContent = msg; t.classList.add('show');
  clearTimeout(tt); tt = setTimeout(()=>t.classList.remove('show'), 1800);
}

document.querySelectorAll('[data-home]').forEach(a=>a.setAttribute('href', HOME_URL));
render();

/* Só na prévia */
if(window.NS_DEMO){
  const bar = document.createElement('div'); bar.className='demo-bar';
  bar.innerHTML = 'Prévia: <button id="dPaid">Simular pagamento</button><button id="dExp" style="background:#d9485f">Simular expiração</button>';
  document.body.appendChild(bar);
  $('#dPaid').onclick = ()=>setState('paid');
  $('#dExp').onclick  = ()=>setState('expired');
}

    @endverbatim
</script>
</body>
</html>
