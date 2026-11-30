# 00 — Resumen ejecutivo

## Proyecto
- **Nombre:** Gacha Guaraní (Laravel 13 + Vue 3 + Inertia 3 + Tailwind 4 + MySQL/SQLite)
- **Fecha de auditoría:** 2026-11-30
- **Actualización post-fix:** 2026-11-30
- **Auditor:** SDET/QA (agente IA en OpenCode)
- **Alcance:** auditoría funcional, seguridad básica, integridad de datos, validación HTTP, importador, migraciones, rendimiento básico y smoke responsive con Playwright. Tras el reporte inicial se aplicaron correcciones de código de aplicación a pedido del usuario; este resumen refleja el estado post-fix.

## Veredicto
**GO CON RIESGOS RESIDUALES**

No se encontraron defectos S1/S2 confirmados. La línea base existente pasa, los flujos críticos de economía/bonus tienen protección transaccional y `lockForUpdate()` verificada en MySQL real. Los BUG-001 a BUG-008 fueron corregidos/verificados en esta sesión; persisten observaciones y riesgos operativos/de hardening (especialmente OBS-007 y remanentes de BUG-003 como rotación/vida útil).

## Resumen de hallazgos

| Severidad | Confirmados | Probables | Observaciones | Total |
|---:|---:|---:|---:|---:|
| S1 Crítico | 0 | 0 | 0 | 0 |
| S2 Alto | 0 | 0 | 0 | 0 |
| S3 Medio | 0 | 0 | 1 | 1 |
| S4 Bajo | 0 | 0 | 6 | 6 |
| S5 Cosmético/menor | 0 | 0 | 2 | 2 |
| **Total** | **0** | **0** | **9** | **9** |

> Conteo post-fix: BUG-001..008 corregidos/verificados. Quedan observaciones/riesgos residuales; ver `04`, `05` y `11`.

## Estado post-fix

| ID | Sev original | Estado | Resumen |
|---|---:|---|---|
| BUG-008 | S3 | CORREGIDO | Header oculta `CoinChip` en `<sm` (`!hidden sm:!inline-flex`); Playwright 375px sin overflow. |
| BUG-002 | S3 | CORREGIDO | Garantía sin pool 3★ rechaza con `ValidationException` sin mutar saldo/pity/pulls. |
| BUG-003 | S3 | PARCIAL | Cookie con `httpOnly`, `secure` según request, `sameSite=lax`; falta rotación/vida útil/política formal. |
| BUG-004 | S4 | CORREGIDO | `count` rechaza booleanos y valores no enteros/permitidos. |
| BUG-005 | S4 | CORREGIDO | Búsqueda de colección normaliza acentos/diacríticos. |
| BUG-006 | S5 | CORREGIDO | `CharacterModal` conserva contenido hasta `@after-leave`. |
| BUG-007 | S4 | CORREGIDO | `aria-label` de tarjeta bloqueada incluye nombre. |
| BUG-001 | S5 | CORREGIDO | README alineado a “la 12ª lo garantiza”. |
| OBS-007 | S3 | ABIERTO | `gacha:import --fresh` sigue siendo destructivo globalmente. |
| OBS-008 | S4 | ABIERTO | Índice de pulls no cubre `ORDER BY id DESC`. |

## Cobertura ejecutada

| Área | Estado | Evidencia |
|---|---|---|
| Línea base | OK | `php artisan test` 10/55, `npm run build` 649 módulos, migraciones up/down/up |
| Economía/tiradas | OK | `tests/QA/EconomyModuleTest.php` 15/115 + concurrencia MySQL 1/8 |
| Bonificación/cooldown | OK | `tests/QA/BonusModuleTest.php` 8/34 + concurrencia MySQL 1/6 |
| Identidad/sesión/PRG | OK parcial | `tests/QA/IdentitySessionTest.php` 7/52, `SecuritySessionTest.php` 4/23; CSRF runtime 419 no verificado por runner |
| Catálogo/anti-spoiler | OK | `tests/QA/CatalogAntiSpoilerTest.php` 6/68 |
| HTTP/validación | OK | `tests/QA/HttpValidationTest.php` 11/38 |
| Frontend Vue | Parcial | Revisión estática + build; sin Vitest/E2E completo |
| Importador/migraciones | OK parcial | `tests/QA/ImportCommandTest.php` 8/38; sin HTTP real Wikipedia |
| Rendimiento | Parcial | Query counts/payloads/EXPLAIN básicos; sin carga real |
| Responsive/compat | Parcial | Playwright smoke Chromium 375/768/1366/1920; sin Firefox/WebKit/Safari real |

## Riesgos residuales
- **No verificado:** CSRF 419 en runtime, E2E real completo, accesibilidad con lector de pantalla real, carga/stress, navegador Safari/iOS, comportamiento detrás de proxy/TLS, reloj cliente desfasado.
- **Hardening pendiente:** rotación/expiración/política formal de cookie `gacha_player`; protección operativa extra para `gacha:import --fresh`.
- **Cambios de esta sesión:** se modificó código de app para fixes y se agregaron/ajustaron pruebas QA/reportes; se instalaron `@playwright/test` y `selenium-webdriver`; `.env` local ignorado.
- **BD:** se creó `gacha_paraguay` vacía en MySQL local porque no existía; se usó para migraciones/QA de concurrencia. Credenciales no se incluyen en este reporte.

## Recomendación
Aceptar fixes BUG-001..008 con regresión verde. Antes de release, definir política de cookie/identidad (remanente BUG-003), mitigar OBS-007 (`--fresh`), y ejecutar smoke manual/E2E en móvil real + validación CSRF runtime en integración.