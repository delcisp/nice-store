# NiceStore 🛍️

Aplicação Full Stack de comércio eletrônico desenvolvida como solução para o desafio técnico de Desenvolvedor Full Stack Júnior.

O NiceStore permite visualizar produtos, montar um carrinho de compras, finalizar pedidos e realizar pagamentos via PIX, utilizando a integração com o gateway **Juntos Se Faz**, em ambiente de testes (Staging).

## 🎯 Objetivo

Desenvolver uma aplicação Full Stack funcional que demonstre conhecimentos em desenvolvimento web, construção de APIs, integração com serviços externos, persistência de dados, validação de informações e organização de código.

## 🚀 Funcionalidades

- Catálogo de produtos.
- Visualização de produtos e preços.
- Adição e remoção de produtos do carrinho.
- Controle de quantidade dos produtos.
- Cálculo automático do subtotal e frete.
- Aplicação de frete grátis para pedidos a partir de R$ 150,00.
- Formulário de identificação do cliente.
- Finalização de pedidos.
- Geração de cobranças PIX.
- Exibição do código PIX para pagamento.
- Consulta do status do pagamento.
- Simulação de aprovação e recusa de pagamentos no ambiente local.
- Persistência de pedidos, produtos e pagamentos no banco de dados.
- Validação de dados e tratamento de erros.

## 🛠️ Tecnologias utilizadas

### Back-end
- PHP
- Laravel 10
- MySQL
- Eloquent ORM
- Laravel HTTP Client

### Front-end
- Blade
- HTML5
- CSS3
- JavaScript
- Tailwind CSS
- Vite

### Integração
- Juntos Se Faz — Gateway de pagamentos PIX (Staging/Sandbox).

### Qualidade
- PHPUnit
- Laravel Testing
- Testes automatizados de funcionalidades e pagamentos.

## 💳 Integração com Juntos Se Faz

A aplicação utiliza o gateway Juntos Se Faz para criar e consultar cobranças PIX.

A integração foi desenvolvida por meio de um serviço dedicado (`JuntosSeFazService`), responsável pela comunicação HTTP com a API externa.

### Fluxo de pagamento

1. O cliente seleciona os produtos e informa seus dados.
2. O back-end valida as informações recebidas.
3. Os produtos são consultados no banco de dados para garantir que os valores utilizados sejam os cadastrados na aplicação.
4. O sistema calcula o subtotal, o frete e o valor total.
5. O pedido e o registro inicial do pagamento são persistidos no banco de dados.
6. O back-end solicita a criação de uma cobrança PIX ao Juntos Se Faz.
7. O código PIX retornado pelo gateway é armazenado e disponibilizado ao cliente.
8. O sistema permite consultar o status do pagamento.

### Operações utilizadas

| Operação | Método HTTP | Endpoint |
|---|---|---|
| Criar cobrança PIX | POST | `/pix` |
| Consultar pagamento | GET | `/pix/{id}` |
| Aprovar pagamento (simulação) | POST | `/pix/{id}/approve` |
| Recusar pagamento (simulação) | POST | `/pix/{id}/decline` |

**Ambiente:** Staging/Sandbox.

As operações de aprovação e recusa utilizadas para demonstração são simulações disponibilizadas pelo ambiente de testes.

A aplicação não realiza movimentações financeiras reais.

## ⚙️ Requisitos para execução

Antes de iniciar, certifique-se de possuir:

- PHP em versão compatível com as dependências do projeto.
- Composer.
- MySQL.
- Node.js e NPM.
- Git.

## 📥 Instalação e execução local

### 1. Clonar o repositório

```bash
git clone https://github.com/delcisp/nice-store.git
```

Entre na pasta do projeto:

```bash
cd nice-store
```

### 2. Instalar as dependências PHP

```bash
composer install
```

### 3. Instalar as dependências JavaScript

```bash
npm install
```

### 4. Configurar as variáveis de ambiente

Crie uma cópia do arquivo de exemplo:

```bash
cp .env.example .env
```

No Windows, também é possível copiar o arquivo manualmente.

Configure as informações do banco de dados e as credenciais do gateway no arquivo `.env`.

### 5. Gerar a chave da aplicação

```bash
php artisan key:generate
```

### 6. Executar as migrations

Certifique-se de que o banco de dados esteja criado e configurado.

```bash
php artisan migrate
```

### 7. Gerar os arquivos do front-end

Para desenvolvimento:

```bash
npm run dev
```

Ou para gerar os arquivos de produção:

```bash
npm run build
```

### 8. Iniciar a aplicação

```bash
php artisan serve
```

A aplicação estará disponível em:

```text
http://127.0.0.1:8000
```

## 🔐 Variáveis de ambiente

As principais variáveis utilizadas são:

| Variável | Descrição |
|---|---|
| `APP_NAME` | Nome da aplicação |
| `APP_ENV` | Ambiente de execução |
| `APP_KEY` | Chave de segurança do Laravel |
| `APP_DEBUG` | Ativa ou desativa o modo de depuração |
| `APP_URL` | Endereço da aplicação |
| `DB_CONNECTION` | Conexão com o banco de dados |
| `DB_HOST` | Servidor do banco de dados |
| `DB_PORT` | Porta do banco de dados |
| `DB_DATABASE` | Nome do banco de dados |
| `DB_USERNAME` | Usuário do banco de dados |
| `DB_PASSWORD` | Senha do banco de dados |
| `JUNTOS_SEFAZ_BASE_URL` | URL da API do Juntos Se Faz |
| `JUNTOS_SEFAZ_TOKEN` | Token de autenticação do gateway |

Exemplo de configuração do gateway:

```env
JUNTOS_SEFAZ_BASE_URL=https://www.juntosefaz.com.br/gateway/api/v1
JUNTOS_SEFAZ_TOKEN=SEU_TOKEN_DE_TESTES
```

**Importante:** nunca compartilhe o arquivo `.env` ou publique credenciais reais no repositório. Utilize o `.env.example` para disponibilizar apenas os nomes das variáveis necessárias.

## 🧪 Testes automatizados

O projeto possui testes automatizados utilizando PHPUnit e as ferramentas de teste do Laravel.

Os testes contemplam:

- Criação de pedidos.
- Validação dos dados recebidos.
- Cálculo de frete.
- Verificação de produtos ativos.
- Prevenção de manipulação de preços pelo front-end.
- Tratamento de falhas na geração de PIX.
- Aprovação e recusa de pagamentos.
- Consulta de status.
- Validação das operações de simulação.

Para executar os testes:

```bash
php artisan test
```

As chamadas ao gateway são simuladas nos testes automatizados, evitando transações reais.

## 🤖 Utilização de inteligência artificial

Durante o desenvolvimento do NiceStore, foi utilizada a ferramenta **ChatGPT (OpenAI)** como apoio ao processo de desenvolvimento.

A inteligência artificial foi utilizada nas seguintes etapas:

- **Planejamento:** Com o CHATGPT eu defini a estrutura da aplicação e modelagem do banco de dados.
- **Front-end:** Criei com o CLAUDE todas as interfaces de front-end, eu mandei para ele a paleta que queria, nome da loja e pedi responsividade e inputs/blocos atuais, ele gerou e eu conectei o front-end com o back-end, deixando ele apenas com a estilização.
- **Testes:** Com o CHATGPT após eu terminar a implantação dos requisitos, pedi apoio na elaboração de cenários de testes automatizados e validação das regras de negócio.
- **Documentação:** Com o CHATGPT auxílio na elaboração e organização deste README.

A conexão com o Gateway foi feito por mim mesma as vezes me deparava com um erro e mandava para o CHATGPT sem expor nenhum tipo de dado, apenas para me dar uma luz.
O código desenvolvido com auxílio de inteligência artificial foi revisado e validado por mim durante a implementação. As funcionalidades foram executadas localmente, os fluxos foram testados manualmente e os testes automatizados foram utilizados para verificar o comportamento da aplicação.

## 📌 Informações do projeto

**Projeto:** NiceStore  
**Tipo:** Aplicação Full Stack — E-commerce  
**Gateway de pagamento:** Juntos Se Faz  
**Ambiente de pagamento:** Staging/Sandbox

**Repositório GitHub:** https://github.com/delcisp/nice-store.git

---

Desenvolvido para o teste técnico para a posição de Desenvolvedor Full Stack Júnior.
