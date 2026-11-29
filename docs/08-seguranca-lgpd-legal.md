# 08 — Segurança, LGPD e requisitos legais

> Lista de requisitos técnicos. Termos de uso, Política de Privacidade e Política de Trocas devem ser
> revisados por um advogado do cliente.

## Segurança da aplicação (Laravel)
- HTTPS obrigatório, HSTS e cabeçalhos via middleware: CSP (liberando apenas Mercado Pago, analytics,
  storage de imagens), `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, `X-Content-Type-Options`.
- Senhas com **argon2id** (`config/hashing.php`). Sessões em Redis; cookies `secure`, `http_only`, `same_site=lax`.
- **CSRF** ativo em todas as rotas web (webhooks excluídos e protegidos por assinatura).
- **Rate limiting** (`RateLimiter::for`): login, cadastro, recuperação de senha, cupom, CEP, frete, criação de
  pagamento, contato, "avise-me".
- Validação com **Form Requests** em toda entrada; **mass assignment** controlado (`$fillable`).
- Eloquent/Query Builder com bindings; nunca concatenar entrada do usuário em `DB::raw`.
- **Autorização** com Policies: cliente só vê os próprios pedidos, endereços e trocas; painel com permissões
  (ver `06-painel-admin.md`). Testes Pest garantindo 403 para acessos indevidos.
- Uploads (fotos de avaliação e produtos): validar MIME real e tamanho, reprocessar com Intervention Image
  (remove EXIF), salvar no storage S3/R2 com nome aleatório, nunca executar.
- Segredos só no `.env` (fora do Git); chaves de terceiros salvas no banco com cast `encrypted`.
- `APP_DEBUG=false` em produção; logs sem CPF completo, sem senha, sem token de cartão. **Sentry** ou Flare para erros.
- `composer audit` e `npm audit` no CI; Dependabot.
- Backups diários do MySQL (Forge/Ploi ou spatie/laravel-backup) com retenção de 30 dias e restauração testada.
- Proteção contra bots no cadastro, contato e "avise-me": **Cloudflare Turnstile**.
- **2FA obrigatório** para toda a equipe do painel.

## Pagamentos / PCI
Cartão tokenizado no navegador pelo SDK do Mercado Pago → a loja não armazena, processa nem transmite
dados de cartão (escopo PCI reduzido, SAQ A). Manter assim.

## LGPD
- **Banner de cookies** com categorias (necessários, desempenho, marketing); GA4 e Meta Pixel só carregam
  após consentimento; preferências alteráveis pelo link no rodapé; consentimento registrado em `consents`.
- **Política de Privacidade:** dados coletados, finalidades, bases legais, compartilhamento (gateway,
  Correios/Melhor Envio, e-mail, ERP fiscal, Google/Meta com consentimento), retenção, direitos e contato do encarregado (DPO).
- **Minimização:** só o necessário (CPF é necessário para nota fiscal e antifraude).
- **Direitos do titular** na área do cliente: baixar meus dados (JSON), corrigir, excluir conta.
  Exclusão = anonimização dos dados pessoais, mantendo pedidos pelo prazo fiscal (5 anos).
- Opt-in de marketing desmarcado por padrão e registrado com data; descadastro em um clique.
- Acesso da equipe a dados de clientes registrado em `audit_logs`.

## Requisitos legais do e-commerce (Brasil)
- **Decreto 7.962/2013:** razão social, CNPJ, endereço físico e eletrônico visíveis; resumo do pedido antes de
  pagar; confirmação imediata; canal de atendimento; informar o direito de arrependimento.
- **CDC art. 49:** arrependimento em 7 dias com reembolso integral (ver `05-frete-e-pedidos.md`).
- **Preços:** valor à vista e total parcelado claros (Lei 10.962/2004 e Decreto 5.903/2006).
- **Nota fiscal** para cada venda (manual ou via Bling/Tiny — ver seção 5.6).
- Termos aceitos no cadastro e versionados.
- Fotos e descrições de marcas revendidas: usar material autorizado pelos fornecedores.
