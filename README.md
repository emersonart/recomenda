# Recomenda

Pesquisa de NPS self-hosted feita com Laravel, Inertia, Vue e Tailwind.

A ideia é manter tudo num único projeto simples de hospedar: você configura os pontos de coleta, acompanha a nota no painel e coloca um tablet no balcão ou envia o link para o cliente avaliar.

## Escopo da v0.1

Esta primeira versão cobre apenas a coleta em balcão (modo totem) e o painel básico:

- Organização única por instalação via `php artisan recomenda:install` (sem cadastro público).
- Coletores do tipo totem (`/t/{token}`) com cor configurável, tela cheia, trava contra envio duplo e reinício automático.
- Quatro modos de vinculação de atendente por coletor: perguntar ao cliente na tela, código curto digitado no totem, atendente fixo no coletor ou sem atendente.
- Painel com NPS geral, promotores/neutros/detratores, evolução por período, ranking por coletor e por atendente e lista de comentários com filtro de detratores.
- Visão restrita para atendentes acompanharem apenas as próprias avaliações.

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

Mais detalhes de configuração e variáveis de ambiente estão em [docs/instalacao.md](docs/instalacao.md).

## Roadmap

- **v0.1:** totem de balcão e painel básico (atual)
- **v0.2:** link público / QR Code e exportação CSV
- **v0.3:** widget embutível e webhook para detratores
- **v0.4:** modo offline no totem (PWA com fila local) e Docker

## Licença

MIT. Veja [LICENSE](LICENSE).
