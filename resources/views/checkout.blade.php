<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Finalizar pedido · NiceStore</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/checkout.css') }}">
</head>

<body>

    <header>
        <div class="wrap nav">
            <a class="logo" href="{{ url('/') }}">
                <div class="logo-mark">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11 20A7 7 0 0 1 4 13c0-5 4-9 16-9 0 12-4 16-9 16z" />
                        <path d="M4 21c3-6 6-9 11-12" />
                    </svg>
                </div>
                <span>Nice <em>Store</em></span>
            </a>

            <span class="secure">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"
                    stroke-linecap="round" stroke-linejoin="round">
                    <rect x="4" y="11" width="16" height="10" rx="3" />
                    <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                </svg>
                Checkout seguro
            </span>
        </div>
    </header>

    <main class="wrap" id="app"></main>

    <footer>© 2026 NiceStore · Delciane Pinheiro</footer>

    <div class="toast" id="toast"></div>

    <script>
        const PRODUCTS = {{ Illuminate\Support\Js::from($produtos) }};
        const PEDIDO_URL = "{{ url('/pedidos') }}";
        const HOME_URL = "{{ url('/') }}";
        const CSRF_TOKEN = "{{ csrf_token() }}";

        @verbatim

            /* ---------- Configurações ---------- */

            const FREE_SHIPPING = 150;
            const SHIPPING = 14.90;

            const brl = value => Number(value).toLocaleString('pt-BR', {
                style: 'currency',
                currency: 'BRL'
            });

            const $ = (selector, root = document) =>
                root.querySelector(selector);

            const app = $('#app');

            /* ---------- Recuperação do carrinho ---------- */

            let cart = {};

            try {
                const savedCart = JSON.parse(
                    sessionStorage.getItem('niceStore-cart') || '[]'
                );

                savedCart.forEach(item => {
                    cart[item.id] = Number(item.quantidade);
                });

            } catch (error) {
                cart = {};
            }

            /* ---------- Ícones ---------- */

            const I = {
                user: `
                    <svg class="ic" width="18" height="18" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                        <circle cx="12" cy="7" r="4"/>
                    </svg>
                `,

                mail: `
                    <svg class="ic" width="18" height="18" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="5" width="18" height="14" rx="3"/>
                        <path d="M3 7l9 6 9-6"/>
                    </svg>
                `,

                check: `
                    <svg width="14" height="14" viewBox="0 0 24 24"
                        fill="none" stroke="#fff" stroke-width="3.5"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 12l5 5L20 7"/>
                    </svg>
                `,

                lock: `
                    <svg width="14" height="14" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2.4"
                        stroke-linecap="round" stroke-linejoin="round">
                        <rect x="4" y="11" width="16" height="10" rx="3"/>
                        <path d="M8 11V7a4 4 0 0 1 8 0v4"/>
                    </svg>
                `,

                pix: `
                    <svg width="26" height="26" viewBox="0 0 24 24"
                        fill="none" stroke="#2f9e6b" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 2.8l4.2 4.2a3 3 0 0 0 2.1.9h.9"/>
                        <path d="M12 21.2l4.2-4.2a3 3 0 0 1 2.1-.9h.9"/>
                        <path d="M12 2.8L7.8 7a3 3 0 0 1-2.1.9h-.9"/>
                        <path d="M12 21.2L7.8 17a3 3 0 0 0-2.1-.9h-.9"/>
                        <path d="M2.8 12l2 2a1.6 1.6 0 0 0 1.1.5h1.3"/>
                        <path d="M2.8 12l2-2a1.6 1.6 0 0 1 1.1-.5h1.3"/>
                        <path d="M21.2 12l-2 2a1.6 1.6 0 0 1-1.1.5h-1.3"/>
                        <path d="M21.2 12l-2-2a1.6 1.6 0 0 0-1.1-.5h-1.3"/>
                    </svg>
                `,

                shield: `
                    <svg width="15" height="15" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2.2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 2l8 3v6c0 5-3.5 9-8 11-4.5-2-8-6-8-11V5z"/>
                        <path d="M9 12l2 2 4-4"/>
                    </svg>
                `,

                bolt: `
                    <svg width="15" height="15" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2.2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M13 2L4 14h7l-1 8 9-12h-7z"/>
                    </svg>
                `,

                leaf: `
                    <svg width="15" height="15" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2.2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11 20A7 7 0 0 1 4 13c0-5 4-9 16-9 0 12-4 16-9 16z"/>
                    </svg>
                `
            };

            /* ---------- Validação do formulário ---------- */

            const FIELDS = [
                {
                    name: 'name',
                    label: 'Nome completo',
                    icon: 'user',
                    placeholder: 'Digite seu nome completo',
                    type: 'text',
                    autocomplete: 'name',
                    check: value =>
                        value.trim().split(/\s+/).filter(part => part.length > 1).length >= 2,
                    message: 'Informe seu nome e sobrenome.'
                },
                {
                    name: 'email',
                    label: 'E-mail',
                    icon: 'mail',
                    placeholder: 'seuemail@exemplo.com',
                    type: 'email',
                    autocomplete: 'email',
                    check: value =>
                        /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value.trim()),
                    message: 'Digite um e-mail válido.'
                }
            ];

            function validateField(field, show = true) {
                const container = $(`[data-f="${field.name}"]`);
                const input = $('input', container);

                const valid = field.check(input.value);

                container.classList.toggle('valid', valid);

                container.classList.toggle(
                    'invalid',
                    show && !valid
                );

                return valid;
            }

            /* ---------- Resumo do pedido ---------- */

            function calc() {
                const lines = Object.keys(cart)
                    .filter(id => cart[id] > 0)
                    .map(id => {
                        const product = PRODUCTS.find(item => item.id == id);

                        if (!product) return null;

                        return {
                            ...product,
                            price: Number(product.price),
                            qty: cart[id],
                            emoji: product.emoji || '🛍️',
                            bg: product.bg || '#e9f6ef'
                        };
                    })
                    .filter(Boolean);

                const subtotal = lines.reduce(
                    (sum, item) => sum + item.price * item.qty,
                    0
                );

                const shipping = lines.length
                    ? (subtotal >= FREE_SHIPPING ? 0 : SHIPPING)
                    : 0;

                return {
                    lines,
                    subtotal,
                    shipping,
                    total: subtotal + shipping,
                    count: lines.reduce((sum, item) => sum + item.qty, 0)
                };
            }

            /* ---------- Etapas do checkout ---------- */

            function stepper() {
                return `
                    <div class="steps">
                        <div class="step done">
                            <i>${I.check}</i>
                            <span>Carrinho</span>
                        </div>

                        <div class="step-line done"></div>

                        <div class="step now">
                            <i>2</i>
                            <span>Dados</span>
                        </div>

                        <div class="step-line"></div>

                        <div class="step">
                            <i>3</i>
                            <span>Pagamento</span>
                        </div>
                    </div>
                `;
            }

            /* ---------- Carrinho vazio ---------- */

            function viewEmpty() {
                app.innerHTML = `
                    <div class="empty">
                        <div class="big">🛒</div>

                        <h2>Seu carrinho está vazio</h2>

                        <p>
                            Adicione alguns produtos antes de finalizar o pedido.
                        </p>

                        <a class="btn" href="${HOME_URL}">
                            Voltar para a loja
                        </a>
                    </div>
                `;
            }

            /* ---------- Exibição do checkout ---------- */

            function viewCheckout() {
                const totals = calc();

                if (!totals.lines.length) {
                    viewEmpty();
                    return;
                }

                const missing = Math.max(
                    0,
                    FREE_SHIPPING - totals.subtotal
                );

                const percentage = Math.min(
                    100,
                    totals.subtotal / FREE_SHIPPING * 100
                );

                app.innerHTML = `
                    ${stepper()}

                    <div class="page-title">
                        <h1>Finalizar pedido</h1>
                        <p>
                            Estamos quase lá! Confira seus dados e o resumo do pedido.
                        </p>
                    </div>

                    <div class="layout">

                        <div>

                            <form
                                id="form"
                                class="card"
                                action="${PEDIDO_URL}"
                                method="POST"
                                novalidate
                            >

                                <div class="card-head">
                                    <div class="num">1</div>
                                    <h2>Dados do cliente</h2>
                                </div>

                                <div class="fields">

                                    ${FIELDS.map(field => `
                                        <div class="field full" data-f="${field.name}">

                                            <label for="${field.name}">
                                                ${field.label}
                                            </label>

                                            <div class="input">

                                                <input
                                                    id="${field.name}"
                                                    name="${field.name}"
                                                    type="${field.type}"
                                                    placeholder="${field.placeholder}"
                                                    autocomplete="${field.autocomplete}"
                                                >

                                                ${I[field.icon]}

                                            </div>

                                            <div class="err">
                                                ${field.message}
                                            </div>

                                        </div>
                                    `).join('')}

                                </div>

                            </form>

                            <div class="card">

                                <div class="card-head">
                                    <div class="num">2</div>
                                    <h2>Forma de pagamento</h2>
                                </div>

                                <div class="pay">

                                    <div class="pay-ic">
                                        ${I.pix}
                                    </div>

                                    <div class="pay-info">
                                        <b>PIX <span>Selecionado</span></b>

                                        <p>
                                            Aprovação na hora. O QR Code será gerado
                                            após a confirmação do pedido.
                                        </p>
                                    </div>

                                    <div class="pay-check">
                                        ${I.check}
                                    </div>

                                </div>

                            </div>

                        </div>

                        <aside class="card summary">

                            <h2>
                                Resumo do pedido
                                <a href="${HOME_URL}">Editar</a>
                            </h2>

                            <div class="items">

                                ${totals.lines.map(item => `
                                    <div class="item">

                                        <div
                                            class="thumb"
                                            style="background:${item.bg}"
                                        >
                                            ${item.emoji}
                                            <b>${item.qty}</b>
                                        </div>

                                        <div class="n">
                                            ${item.name}

                                            <small>
                                                ${item.qty} × ${brl(item.price)}
                                            </small>
                                        </div>

                                        <div class="p">
                                            ${brl(item.price * item.qty)}
                                        </div>

                                    </div>
                                `).join('')}

                            </div>

                            <div class="ship-bar">

                                ${missing > 0
                        ? `Faltam <b>${brl(missing)}</b> para ganhar <b>frete grátis</b> 🚚`
                        : `<b>Parabéns!</b> Você ganhou frete grátis 🎉`
                    }

                                <div class="track">
                                    <i style="width:${percentage}%"></i>
                                </div>

                            </div>

                            <div class="totals">

                                <div class="row">
                                    <span>Subtotal</span>
                                    <span>${brl(totals.subtotal)}</span>
                                </div>

                                <div class="row">
                                    <span>Frete</span>
                                    <span>
                                        ${totals.shipping ? brl(totals.shipping) : 'Grátis'}
                                    </span>
                                </div>

                                <div class="row total">
                                    <span>Total</span>
                                    <span>${brl(totals.total)}</span>
                                </div>

                            </div>

                            <button
                                class="btn"
                                type="submit"
                                form="form"
                                id="confirm"
                            >
                                ${I.lock}
                                Confirmar pedido e gerar PIX
                            </button>

                            <p class="legal">
                                Ao confirmar, você concorda com a criação do pedido
                                e a geração da cobrança PIX.
                            </p>

                            <div class="trust">
                                <span>${I.shield} Compra segura</span>
                                <span>${I.bolt} Pagamento instantâneo</span>
                                <span>${I.leaf} Embalagem eco</span>
                            </div>

                        </aside>

                    </div>
                `;

                bindForm();
            }

            /* ---------- Envio do formulário ---------- */

            function bindForm() {

                FIELDS.forEach(field => {

                    const input = $(`#${field.name}`);

                    input.addEventListener('input', () => {

                        const container = $(`[data-f="${field.name}"]`);

                        if (container.classList.contains('invalid')) {
                            validateField(field);
                        } else {
                            container.classList.toggle(
                                'valid',
                                field.check(input.value)
                            );
                        }

                    });

                    input.addEventListener('blur', () => {
                        if (input.value) {
                            validateField(field);
                        }
                    });

                });

                $('#form').addEventListener('submit', async event => {

                    event.preventDefault();

                    const results = FIELDS.map(field =>
                        validateField(field, true)
                    );

                    const firstInvalid = results.indexOf(false);

                    if (firstInvalid >= 0) {
                        $(`#${FIELDS[firstInvalid].name}`).focus();
                        return;
                    }

                    const items = Object.entries(cart)
                        .filter(([id, quantity]) => quantity > 0)
                        .map(([id, quantity]) => ({
                            produto_id: Number(id),
                            quantidade: Number(quantity)
                        }));

                    if (!items.length) {
                        toast('Seu carrinho está vazio.');
                        return;
                    }

                    const customer = {
                        nome_cliente: $('#name').value.trim(),
                        email_cliente: $('#email').value.trim()
                    };

                    const button = $('#confirm');

                    button.disabled = true;
                    button.textContent = 'Processando pedido...';

                    try {
    const response = await fetch(PEDIDO_URL, {
        method: 'POST',

        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': CSRF_TOKEN
        },

        body: JSON.stringify({
            ...customer,
            itens: items
        })
    });

    const data = await response.json();

    if (!response.ok) {
        if (data.errors) {
            const messages = Object.values(data.errors).flat();
            throw new Error(messages.join('\n'));
        }

        throw new Error(
            data.message || 'Não foi possível processar seu pedido.'
        );
    }

    if (!data.redirect_url) {
        throw new Error(
            'O servidor não retornou o endereço do pagamento.'
        );
    }

    // Redireciona para a página do pagamento
    window.location.href = data.redirect_url;

} catch (error) {

    toast(error.message || 'Erro ao processar pedido.');

    button.disabled = false;
    button.innerHTML = `${I.lock} Confirmar pedido e gerar PIX`;

}
                });

            }

            let toastTimer;

            function toast(message) {

                const element = $('#toast');

                element.textContent = message;
                element.classList.add('show');

                clearTimeout(toastTimer);

                toastTimer = setTimeout(() => {
                    element.classList.remove('show');
                }, 3000);

            }

            /* ---------- Inicialização ---------- */

            viewCheckout();

        @endverbatim
    </script>

</body>

</html>
