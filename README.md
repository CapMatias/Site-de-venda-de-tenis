# Loja de tênis — {{NOME_DA_MARCA}}

E-commerce de tênis em Laravel 13 + Vue 3 (Inertia, SSR) + MySQL 8 + Redis.
Especificação completa em `CLAUDE.md` e `docs/` (roadmap em `docs/09-roadmap.md`).

## Status
- [x] Fase 0 — Fundação
- [x] Fase 1 — Catálogo (40 tênis de exemplo: `php artisan migrate:fresh --seed`)
- [x] Fase 2 — Conta, login e CEP (login com Google só aparece com `GOOGLE_CLIENT_ID` no `.env`)
- [x] Fase 3 — Carrinho e frete (sem `MELHORENVIO_TOKEN`/`CORREIOS_*` o frete usa a tabela de contingência por UF de `config/store.php`)
- [ ] Fases 4 a 8

## Rodar localmente (Windows + Docker Desktop)
PHP, MySQL e Redis rodam no Laravel Sail (Docker). Node roda no Windows.

```powershell
docker compose up -d                                  # sobe app (porta 80), MySQL e Redis
docker compose exec laravel.test php artisan migrate --seed  # tabelas + catálogo de exemplo
npm install
npm run dev                                           # Vite com hot reload
```
Abra http://localhost.

> O script `vendor/bin/sail` é bash. No PowerShell, use `docker compose exec laravel.test <comando>`
> (ou rode `./vendor/bin/sail <comando>` no Git Bash / WSL).

Primeira instalação a partir do Git (sem `vendor/`):
```powershell
copy .env.example .env
docker run --rm -v "${PWD}:/opt" -w /opt laravelsail/php84-composer:latest composer install
docker compose up -d
docker compose exec laravel.test php artisan key:generate
```

## Qualidade (obrigatório ao fim de cada fase)
```powershell
docker compose exec laravel.test ./vendor/bin/pint
docker compose exec laravel.test ./vendor/bin/phpstan analyse --memory-limit=1G
docker compose exec laravel.test php artisan test
npm run build
```
O CI (`.github/workflows/ci.yml`) roda os mesmos passos em cada push e pull request.

## Outros serviços
```powershell
docker compose exec laravel.test php artisan horizon          # filas (painel em /horizon)
docker compose exec laravel.test php artisan schedule:work    # agendador
docker compose exec laravel.test php artisan inertia:start-ssr  # SSR (após npm run build)
```

## Onde trocar a marca
- Nome, CNPJ, razão social, endereço, SAC e WhatsApp: `.env` (`APP_NAME`, `BRAND_*`) lidos por `config/brand.php`.
- Cores e raios: variáveis CSS no topo de `resources/css/app.css`. Nenhum componente tem cor fixa.
- Fontes: Inter (texto) e Sora (títulos), servidas localmente via `@fontsource`.

## Notas de ambiente (Windows)
- `SUPERVISOR_PHP_USER=root` no `.env`: o bind mount do Windows aparece como root:755 no container e o
  usuário `sail` não consegue gravar em `storage/` e `bootstrap/cache/`.
- `vue` e `@vue/server-renderer` fixados em **3.5.43** (`overrides` no `package.json`): a partir do 3.5.44 o SSR
  converte `innerHTML` para string e o `@inertiajs/vue3` 2.x (usado pelo Breeze) passa a renderizar
  `[object Promise]`. Remover o pin ao migrar para Inertia 3.
- O servidor SSR leva ~8 s para subir neste ambiente; o Laravel cai para renderização no navegador enquanto isso.
- Requisições ficam lentas (~4 s) porque o código está em disco NTFS montado no Docker. Para velocidade
  real, clone o projeto dentro do WSL2 (`\\wsl$\...`) e rode o Sail de lá.
