# Instalação

Guia para rodar o Recomenda em ambiente local ou servidor próprio.

## Requisitos

- PHP 8.3 ou superior com extensões `pdo_sqlite` (padrão), `mbstring`, `openssl`, `tokenizer`, `xml` e `ctype`
- Composer 2
- Node.js 22+ e npm

No Ubuntu/Debian, para usar SQLite:

```bash
sudo apt install php8.3-sqlite3
```

## Passo a passo

1. Clone o repositório e execute a configuração inicial:

```bash
git clone git@github.com:emersonart/recomenda.git
cd recomenda
composer setup
```

O script `composer setup` instala as dependências PHP e JS, copia `.env.example` para `.env`, gera `APP_KEY`, cria o banco SQLite, roda as migrations e gera o build de produção em `public/build`.

2. Crie a organização e o administrador inicial:

```bash
php artisan recomenda:install
```

3. Em desenvolvimento, suba o servidor PHP e o Vite em terminais separados:

```bash
php artisan serve
npm run dev
```

Em produção, aponte seu servidor web (Nginx, Caddy ou Apache) para a pasta `public/` após rodar `npm run build`.

## Variáveis de ambiente principais

| Variável                     | Padrão                  | Descrição                                               |
| ---------------------------- | ----------------------- | ------------------------------------------------------- |
| `APP_URL`                    | `http://localhost:8000` | URL base usada nos links dos totens                     |
| `APP_TIMEZONE`               | `America/Sao_Paulo`     | Fuso usado no agrupamento por período                   |
| `REQUIRE_EMAIL_VERIFICATION` | `false`                 | Exige confirmação de e-mail ao entrar no painel         |
| `DB_CONNECTION`              | `sqlite`                | Banco de dados (`sqlite`, `mysql` ou `pgsql`)           |
| `RECOMENDA_PRIMARY_COLOR`    | `#2563EB`               | Cor primária da marca nos botões e destaques            |
| `RECOMENDA_SECONDARY_COLOR`  | `#0D9488`               | Cor secundária usada em indicadores positivos e badges  |
| `RECOMENDA_DEFAULT_THEME`    | `system`                | Tema inicial da interface (`light`, `dark` ou `system`) |

Para usar MySQL ou PostgreSQL, ajuste `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` e `DB_PASSWORD` no `.env` antes de rodar `php artisan migrate`.

## Docker (self-host)

O `compose.yaml` sobe a aplicação web (`app`) e o worker de fila para webhooks (`worker`) usando SQLite persistido no volume `recomenda_data`.

1. Copie `.env.example` para `.env`, ajuste `APP_URL` e gere uma `APP_KEY` (por exemplo com `php artisan key:generate --show` ou `openssl rand -base64 32` precedido de `base64:`).
2. Suba os containers:

```bash
docker compose up -d --build
```

3. Crie a organização e o administrador inicial:

```bash
docker compose exec app php artisan recomenda:install
```

Por padrão a aplicação responde na porta `8080` (ajustável via `APP_PORT` no `.env`).

## Verificações

Para rodar formatação, análise estática, checagem de tipos e testes:

```bash
composer ci:check
```
