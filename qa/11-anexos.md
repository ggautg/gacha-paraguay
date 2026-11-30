# 11 — Anexos

## A. Comandos ejecutados (relevantes)

```bash
# Fase 0 - reconocimiento
php -v
composer --version
node -v
npm -v
mysql --version
git status --short
Test-Path vendor,node_modules,.env,.env.testing

# Fase 1 - línea base
composer install --no-interaction
npm ci
mysql -u root -e "CREATE DATABASE IF NOT EXISTS gacha_paraguay ..."
Copy-Item .env.example .env  # + configuración local
php artisan key:generate --force
php artisan migrate --force
php artisan migrate:rollback --force
php artisan migrate --force
php artisan test --compact           # 10 passed, 55 assertions
npm run build                        # 649 modules
php artisan about
composer validate --no-check-publish
git diff --check

# Módulos QA
php artisan test --compact tests/QA/EconomyModuleTest.php      # 15/115
vendor/bin/phpunit --configuration=tests/QA/phpunit.mysql.xml --filter=ConcurrencyPullTest
php artisan test --compact tests/QA/BonusModuleTest.php        # 8/34
vendor/bin/phpunit --configuration=tests/QA/phpunit.mysql.xml --filter=ConcurrencyBonusTest
php artisan test --compact tests/QA/IdentitySessionTest.php   # 7/52
php artisan test --compact tests/QA/SecuritySessionTest.php   # 4/23
php artisan test --compact tests/QA/CatalogAntiSpoilerTest.php # 6/68
php artisan test --compact tests/QA/HttpValidationTest.php     # 11/38
php artisan test --compact tests/QA/ImportCommandTest.php     # 8/38
php artisan test --compact tests/QA/PerformanceHealthTest.php  # 6/18

# Módulo 9
npm install -D @playwright/test selenium-webdriver
npx playwright install chromium
php artisan serve --host=127.0.0.1 --port=8099
node tests/QA/playwright-smoke.mjs
```

## B. Evidencia de pruebas QA

| Suite | Resultado |
|---|---|
| `tests/Feature/GachaTest.php` (base) | 10 passed, 55 assertions (auditoría inicial) / 9 passed, 54 assertions (post-fix) |
| `tests/QA/EconomyModuleTest.php` | 15 passed, 115 assertions (inicial); post-fix ajustado para BUG-002 |
| `tests/QA/ConcurrencyPullTest.php` (MySQL) | 1 passed, 8 assertions |
| `tests/QA/BonusModuleTest.php` | 8 passed, 34 assertions |
| `tests/QA/ConcurrencyBonusTest.php` (MySQL) | 1 passed, 6 assertions |
| `tests/QA/IdentitySessionTest.php` | 7 passed, 52 assertions |
| `tests/QA/SecuritySessionTest.php` | 4 passed, 23 assertions |
| `tests/QA/CatalogAntiSpoilerTest.php` | 6 passed, 68 assertions |
| `tests/QA/HttpValidationTest.php` | 11 passed, 38 assertions (inicial); post-fix ajustado para BUG-004 |
| `tests/QA/ImportCommandTest.php` | 8 passed, 38 assertions |
| `tests/QA/PerformanceHealthTest.php` | 6 passed, 18 assertions |
| Post-fix focal | `tests/QA/EconomyModuleTest.php tests/QA/HttpValidationTest.php` = 26 passed, 159 assertions |

## C. Evidencia Playwright
- `qa/screenshots/home-1366.png`
- `qa/screenshots/home-375.png`
- `qa/screenshots/home-768.png`
- `qa/screenshots/home-1920.png`
- `qa/screenshots/album-1366.png`
- `qa/screenshots/album-375.png`
- Resultado consola: `{"consoleErrors":[],"ok":true}`
- Overflow móvil medido pre-fix: `/` y `/coleccion` `scrollWidth=428`, `clientWidth=375`.
- Post-fix (tras rebuild + serve): `/` y `/coleccion` en 375x812 devolvieron `{"sw":375,"cw":375}`.

## D. Hallazgos registrados
Ver `02-bugs-S1-criticos.md` a `05-bugs-S4-S5-menores.md`.

## E. Cambios realizados por la auditoría/fixes

| Ruta | Tipo | Motivo |
|---|---|---|
| `app/Http/Controllers/GachaController.php` | Modificado | Validación estricta `count` (BUG-004) |
| `app/Services/GachaService.php` | Modificado | Garantía sin legendarios rechaza sin mutar estado (BUG-002) |
| `app/Http/Middleware/EnsurePlayer.php` | Modificado | Flags explícitos de cookie (BUG-003 parcial) |
| `resources/js/Layouts/AppLayout.vue` | Modificado | Ocultar `CoinChip` en `<sm` para evitar overflow (BUG-008) |
| `resources/js/pages/Album.vue` | Modificado | Normalización de acentos en búsqueda (BUG-005) |
| `resources/js/Components/CharacterCard.vue` | Modificado | `aria-label` con nombre en bloqueadas (BUG-007) |
| `resources/js/Components/CharacterModal.vue` | Modificado | Mantener contenido hasta `after-leave` (BUG-006) |
| `README.md` | Modificado | Alinear texto de garantía (BUG-001) |
| `tests/QA/*` | Nuevos/modificados | Evidencia automatizada y regresión post-fix |
| `qa/*` | Nuevos/modificados | Entregables QA y actualización post-fix |
| `package.json`, `package-lock.json` | Modificados | Instalación Playwright/Selenium pedida por usuario |
| `.env` | Creado local, ignorado por git | Ejecución local/QA; credenciales no incluidas |

## F. Limitaciones
- CSRF 419 no verificado en runtime por comportamiento del test runner.
- No se ejecutó E2E completo con interacción de usuario real.
- No se probó Firefox/WebKit/Safari/iOS/Android real.
- No se ejecutó carga/stress.
- No se ejecutó importación real contra Wikipedia.
- `gacha_paraguay` fue creada vacía porque no existía; no se tocaron otras BD.

## G. Limpieza
- Servidores `php artisan serve` iniciados para smoke/fixes fueron detenidos al terminar cada verificación.
- Datos de prueba sembrados para Playwright fueron truncados al finalizar el smoke.