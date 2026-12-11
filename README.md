# Recomenda

Pesquisa de NPS self-hosted feita com Laravel, Inertia, Vue e Tailwind.

A ideia é manter tudo num único projeto simples de hospedar: você configura os pontos de coleta, acompanha a nota no painel e coloca um tablet no balcão, envia o link ou embute o widget no site.

## Escopo da v0.3

Esta versão cobre coleta em totem, link/QR Code, widget embutível e alertas de detratores:

- Organização única por instalação via `php artisan recomenda:install` (sem cadastro público).
- Coletores do tipo **Totem** (`/t/{token}`) com cor configurável, tela cheia, trava contra envio duplo e reinício automático.
- Coletores do tipo **Link / QR Code** (`/c/{token}`) com geração de QR Code em SVG, vinculação de atendente via `?a=CODIGO` e rastreamento de origem (`?utm_source=` ou `?source=`).
- Coletores do tipo **Widget (site)** com script leve em JS puro (`widget/`), Shadow DOM isolado e API pública em `/api/v1/widget/{token}`.
- Quatro modos de vinculação de atendente por coletor: perguntar ao cliente, código curto digitado no totem, atendente fixo no coletor ou sem atendente.
- Webhook assinado (HMAC-SHA256) disparado em fila quando entra uma avaliação de detrator (`0–6`).
- Painel com NPS geral, promotores/neutros/detratores, evolução por período, ranking por coletor e por atendente, comentários com filtro de detratores e exportação CSV.
- Visão restrita para atendentes acompanharem e exportarem apenas as próprias avaliações.

## Requisitos

- PHP 8.3+ com `pdo_sqlite` (ou driver MySQL/PostgreSQL)
- Composer 2
- Node 22+ e npm

## Instalação rápida

```bash
git clone git@github.com:emersonart/recomenda.git
cd recomenda
composer setup
php artisan recomenda:install
php artisan serve
```

Para testar localmente com dados fictícios (organização _Padaria Pão de Mel_, dois totens, três atendentes e 350 respostas nos últimos 90 dias):

```bash
php artisan migrate:fresh --seed
```

O seeder cria o usuário `admin@paodemel.com.br` com senha `password`.

Mais detalhes estão em [docs/instalacao.md](docs/instalacao.md) e [docs/widget.md](docs/widget.md).

## Roadmap

- **v0.1:** totem de balcão e painel básico
- **v0.2:** link público / QR Code e exportação CSV
- **v0.3:** widget embutível e webhook para detratores (atual)
- **v0.4:** modo offline no totem (PWA com fila local) e Docker

## Licença

MIT. Veja [LICENSE](LICENSE).
