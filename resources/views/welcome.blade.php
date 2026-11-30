<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nice Store</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/home.css') }}">
</head>

<body>

    <header>
        <div class="wrap nav">
            <div class="logo">
                <div class="logo-mark">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11 20A7 7 0 0 1 4 13c0-5 4-9 16-9 0 12-4 16-9 16z" />
                        <path d="M4 21c3-6 6-9 11-12" />
                    </svg>
                </div>
                <span>Nice <em>Store</em></span>
            </div>
            <label class="search">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round">
                    <circle cx="11" cy="11" r="7" />
                    <path d="M21 21l-4.3-4.3" />
                </svg>
                <input id="q" type="search" placeholder="Buscar produtos..." aria-label="Buscar produtos">
            </label>
            <button class="cart-btn" id="cartBtn" aria-label="Ver carrinho">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z" />
                    <path d="M3 6h18" />
                    <path d="M16 10a4 4 0 0 1-8 0" />
                </svg>
                <span class="badge" id="badge">0</span>
            </button>
        </div>
    </header>

    <main class="wrap">
        <section class="hero">
            <div class="blob a"></div>
            <div class="blob b"></div>
            <div style="position:relative">
                <span class="tag">🌿 Novidades da estação</span>
                <h1>Pequenos detalhes para uma vida <em>mais leve</em></h1>
                <p>Produtos selecionados para deixar sua casa e sua rotina mais bonitas, naturais e acolhedoras.</p>
                <a class="cta" href="#produtos">Ver produtos
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 12h14M13 6l6 6-6 6" />
                    </svg>
                </a>
            </div>
            <div class="hero-art" style="position:relative">🪴</div>
        </section>

        <div class="section-head" id="produtos">
            <div>
                <h2>Nossos produtos</h2>
                <small id="count"></small>
            </div>
            <div class="chips" id="chips"></div>
        </div>

        <div class="grid" id="grid"></div>
    </main>

    <footer>© 2026 NiceStore · Delciane Pinheiro</footer>

    <div class="overlay" id="overlay"></div>
    <aside class="drawer" id="drawer" aria-label="Carrinho">
        <div class="d-head">
            <h3>Seu carrinho <small id="dCount"></small></h3>
            <button class="close" id="closeBtn" aria-label="Fechar">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                    stroke-linecap="round">
                    <path d="M18 6L6 18M6 6l12 12" />
                </svg>
            </button>
        </div>
        <div class="d-body" id="dBody"></div>
        <div class="d-foot">
            <div class="row"><span>Subtotal</span><span id="sub">R$ 0,00</span></div>
            <div class="row"><span>Frete</span><span id="ship">—</span></div>
            <div class="row total"><span>Total</span><span id="total">R$ 0,00</span></div>
            <button class="checkout" id="checkout">Finalizar compra</button>
        </div>
    </aside>

    <div class="toast" id="toast"><i>✓</i><span id="toastMsg"></span></div>


    <script>
        const PRODUCTS = {{ Illuminate\Support\Js::from($produtos) }};
        const CHECKOUT_URL = @json(route('checkout'));

        @verbatim

            const FREE_SHIPPING = 150;

            const brl = n => n.toLocaleString('pt-BR', {
                style: 'currency',
                currency: 'BRL'
            });

            const $ = s => document.querySelector(s);

            let cart = {};
            let favs = new Set();
            let filter = 'Todos';
            let query = '';

            try {
                cart = JSON.parse(localStorage.getItem('aaMdsStore-cart') || '{}');
            } catch (e) { }

            const save = () => {
                try {
                    localStorage.setItem('aaMdsStore-cart', JSON.stringify(cart));
                } catch (e) { }
            };

            const cats = ['Todos', ...new Set(PRODUCTS.map(p => p.cat))];

            function renderChips() {
                $('#chips').innerHTML = cats.map(c =>
                    `<button class="chip ${c === filter ? 'active' : ''}" data-cat="${c}">${c}</button>`
                ).join('');
            }

            function renderGrid() {
                const list = PRODUCTS.filter(p =>
                    (filter === 'Todos' || p.cat === filter) &&
                    p.name.toLowerCase().includes(query.toLowerCase())
                );

                $('#count').textContent = list.length + (list.length === 1 ? ' item' : ' itens');

                if (!list.length) {
                    $('#grid').innerHTML = '<div class="empty">Nenhum produto encontrado 🔍</div>';
                    return;
                }

                $('#grid').innerHTML = list.map((p, i) => `
                <article class="card" style="animation-delay:${i * 40}ms">
                    <div class="thumb" style="background:${p.bg}">
                        ${p.label ? `<span class="label" style="position:absolute;display:block;filter:none;transform:none">${p.label}</span>` : ''}

                        <button class="fav ${favs.has(p.id) ? 'on' : ''}" data-fav="${p.id}" aria-label="Favoritar">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round">
                                <path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/>
                            </svg>
                        </button>

                        <span>${p.emoji}</span>
                    </div>

                    <div class="info">
                        <div class="cat">${p.cat}</div>
                        <div class="name">${p.name}</div>

                        <div class="rating">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1z"/>
                            </svg>
                            ${p.rating.toFixed(1)}
                        </div>

                        <div class="foot">
                            <div class="price">${brl(p.price)}</div>

                            <button class="add" data-add="${p.id}" aria-label="Adicionar ${p.name} ao carrinho">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round">
                                    <path d="M12 5v14M5 12h14"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </article>
            `).join('');
            }

            function totals() {
                let items = 0;
                let sub = 0;

                for (const id in cart) {
                    const p = PRODUCTS.find(x => x.id == id);

                    if (!p) continue;

                    items += cart[id];
                    sub += p.price * cart[id];
                }

                return { items, sub };
            }

            function renderCart() {
                const { items, sub } = totals();

                const badge = $('#badge');

                badge.textContent = items;
                badge.classList.toggle('show', items > 0);

                $('#dCount').textContent = items ? `(${items})` : '';

                const ids = Object.keys(cart).filter(id => cart[id] > 0);

                $('#dBody').innerHTML = ids.length
                    ? ids.map(id => {
                        const p = PRODUCTS.find(x => x.id == id);
                        const q = cart[id];

                        return `
                        <div class="line">
                            <div class="l-thumb" style="background:${p.bg}">${p.emoji}</div>

                            <div class="l-info">
                                <div class="l-name">${p.name}</div>
                                <div class="l-price">${brl(p.price)}</div>

                                <div class="qty">
                                    <button data-dec="${id}" aria-label="Diminuir">−</button>
                                    <b>${q}</b>
                                    <button data-inc="${id}" aria-label="Aumentar">+</button>
                                </div>
                            </div>

                            <div>
                                <div class="l-total">${brl(p.price * q)}</div>
                                <button class="rm" data-rm="${id}">remover</button>
                            </div>
                        </div>
                    `;
                    }).join('')
                    : `
                    <div class="d-empty">
                        <div class="big">🛒</div>
                        <p>
                            <b>Seu carrinho está vazio</b><br>
                            Adicione produtos tocando no botão +
                        </p>
                    </div>
                `;

                const ship = sub === 0 ? null : (sub >= FREE_SHIPPING ? 0 : 14.9);

                $('#sub').textContent = brl(sub);
                $('#ship').textContent = ship === null ? '—' : (ship === 0 ? 'Grátis 🎉' : brl(ship));
                $('#total').textContent = brl(sub + (ship || 0));

                $('#checkout').disabled = items === 0;

                save();
            }

            let toastT;

            function toast(msg) {
                $('#toastMsg').textContent = msg;
                $('#toast').classList.add('show');

                clearTimeout(toastT);

                toastT = setTimeout(() => {
                    $('#toast').classList.remove('show');
                }, 2000);
            }

            function add(id) {
                const p = PRODUCTS.find(x => x.id === id);

                if (!p) {
                    toast('Produto indisponível');
                    return;
                }

                cart[id] = (cart[id] || 0) + 1;

                renderCart();

                const b = $('#cartBtn');

                b.classList.remove('bump');
                void b.offsetWidth;
                b.classList.add('bump');

                toast(`${p.name} adicionado`);
            }

            const openCart = () => {
                $('#drawer').classList.add('open');
                $('#overlay').classList.add('open');
            };

            const closeCart = () => {
                $('#drawer').classList.remove('open');
                $('#overlay').classList.remove('open');
            };

            document.addEventListener('click', e => {
                const t = e.target.closest('button');

                if (!t) return;

                if (t.dataset.add) {
                    add(+t.dataset.add);
                } else if (t.dataset.fav) {
                    const id = +t.dataset.fav;

                    favs.has(id) ? favs.delete(id) : favs.add(id);

                    t.classList.toggle('on');
                } else if (t.dataset.cat) {
                    filter = t.dataset.cat;
                    renderChips();
                    renderGrid();
                } else if (t.dataset.inc) {
                    cart[t.dataset.inc]++;
                    renderCart();
                } else if (t.dataset.dec) {
                    cart[t.dataset.dec]--;

                    if (cart[t.dataset.dec] <= 0) {
                        delete cart[t.dataset.dec];
                    }

                    renderCart();
                } else if (t.dataset.rm) {
                    delete cart[t.dataset.rm];
                    renderCart();
                }
            });

            $('#cartBtn').onclick = openCart;
            $('#closeBtn').onclick = closeCart;
            $('#overlay').onclick = closeCart;

            document.addEventListener('keydown', e => {
                if (e.key === 'Escape') closeCart();
            });

            $('#q').addEventListener('input', e => {
                query = e.target.value;
                renderGrid();
            });

            $('#checkout').onclick = () => {
                const produtos = Object.entries(cart)
                    .filter(([id, quantidade]) => quantidade > 0)
                    .map(([id, quantidade]) => ({
                        id: Number(id),
                        quantidade: quantidade
                    }));

                if (produtos.length === 0) {
                    toast('Seu carrinho está vazio');
                    return;
                }

                sessionStorage.setItem(
                    'niceStore-cart',
                    JSON.stringify(produtos)
                );

                window.location.href = CHECKOUT_URL;
            };
            renderChips();
            renderGrid();
            renderCart();

        @endverbatim
    </script>

</body>

</html>
