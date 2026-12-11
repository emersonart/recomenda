# Widget e API de coleta

O widget embutível roda em JavaScript puro (Shadow DOM isolado) e gera um bundle separado em `public/widget/recomenda.js`:

```bash
npm run build:widget
```

## Instalação em um site

Crie um coletor do tipo **Widget (site)** no painel e cole a tag gerada antes de `</body>`:

```html
<script
    src="https://nps.suaempresa.com.br/widget/recomenda.js"
    data-token="SEU_TOKEN"
    defer
></script>
```

Atributos opcionais:

- `data-attendant="JUL"`: vincula o código de um atendente ativo.
- `data-source="checkout"`: sobrescreve a origem enviada (por padrão usa a URL da página).
- `data-position="left"`: posiciona o botão no canto inferior esquerdo (padrão `right`).
- `data-base-url="https://..."`: define a URL da API quando o script estiver hospedado em outro domínio/CDN.

## Endpoints públicos do widget

- `GET /api/v1/widget/{token}`: retorna configuração do coletor (`organization_name`, `name`, `question`, `color`, `attendant_mode` e lista de atendentes quando aplicável).
- `POST /api/v1/widget/{token}/responses`: registra uma resposta JSON (`score` obrigatório de `0` a `10`, `comment`, `attendant_id` ou `attendant_code`, `source`).

## Webhook para detratores

Quando uma resposta entra com nota de `0` a `6` e a organização tem uma URL configurada em **Webhooks**, um job enfileirado envia um `POST` com o cabeçalho `X-Recomenda-Event: response.detractor`.

Se um segredo estiver configurado, o cabeçalho `X-Recomenda-Signature` traz o HMAC-SHA256 em hexadecimal do corpo JSON bruto:

```php
$esperado = hash_hmac('sha256', $rawBody, $segredo);
$valido = hash_equals($esperado, $request->header('X-Recomenda-Signature', ''));
```
