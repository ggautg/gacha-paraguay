# 07 — Casos de prueba

## Convenciones
- **Estado:** OK, FALLA, PARCIAL, NO VERIFICADO.
- **Evidencia:** archivo de test, comando, captura o revisión de código.

## Casos ejecutados (resumen)

| ID | Módulo | Caso | Tipo | Esperado | Actual | Estado | Evidencia |
|---|---|---|---|---|---|---|---|
| CP-001 | Base | Migraciones up/down/up en BD QA | BD | Sin errores | OK | OK | Fase 1, MySQL `gacha_paraguay` |
| CP-002 | Base | Suite existente | Regresión | 10/55 pasan | 10/55 pasan | OK | `php artisan test` |
| CP-003 | Base | Build frontend | Smoke | Build limpio | 649 módulos | OK | `npm run build` |
| CP-010 | Economía | POST /tirar count inválidos | Validación | 302 + error, sin mutación | Rechazados | OK | `EconomyModuleTest` |
| CP-011 | Economía | POST /tirar count='1' | Validación | Aceptado, 1 pull | OK | OK | `EconomyModuleTest` |
| CP-012 | Economía | Saldo insuficiente | Límite | Rechazo, sin mutación | OK | OK | `EconomyModuleTest` |
| CP-013 | Economía | ×10 con 1 guaraní menos | Límite | Rechazo | OK | OK | `EconomyModuleTest` |
| CP-014 | Economía | Saldo nunca negativo | Límite | coins >= 0 | OK | OK | `EconomyModuleTest` |
| CP-015 | Economía | Reembolso duplicado común 20% | Cálculo | 20% | OK | OK | `EconomyModuleTest` |
| CP-016 | Economía | Reembolso duplicado legendario 100% | Cálculo | 100% | OK | OK | `EconomyModuleTest` |
| CP-017 | Economía | Garantía 12ª tirada | Regla | Legendario en 12ª | OK código / README diverge | FALLA doc | `EconomyModuleTest`, BUG-001 |
| CP-018 | Economía | Sin legendarios en catálogo | Integridad | Error controlado | Fallback no legendario, pity++ | FALLA | BUG-002 |
| CP-019 | Economía | ×10 sin repetidos con 10 disponibles | Regla | 10 IDs únicos | OK | OK | `EconomyModuleTest` |
| CP-020 | Economía | Catálogo vacío | Integridad | Rechazo sin cobro | OK | OK | `EconomyModuleTest` |
| CP-021 | Economía | PRG consume flash | Funcional | 1er GET tiene lastPull, 2do no | OK | OK | `EconomyModuleTest` |
| CP-022 | Economía | Reenvío POST | Idempotencia | Cobraría otra vez por diseño | Cobra dos veces | OK por diseño | `EconomyModuleTest` |
| CP-023 | Economía | Dos pulls simultáneos saldo justo | Concurrencia | Solo 1 éxito | 1 éxito, 1 fallo, saldo 0 | OK | `ConcurrencyPullTest` MySQL |
| CP-030 | Bonus | Primera reclamación | Funcional | Acredita 1 SM | OK | OK | `BonusModuleTest` |
| CP-031 | Bonus | Segundo reclamo en cooldown | Validación | Error bonus | OK | OK | `BonusModuleTest` |
| CP-032 | Bonus | 1s antes límite | Límite | Rechazado | OK | OK | `BonusModuleTest` |
| CP-033 | Bonus | Límite exacto | Límite | Aceptado | OK | OK | `BonusModuleTest` |
| CP-034 | Bonus | Tras cooldown | Funcional | Aceptado | OK | OK | `BonusModuleTest` |
| CP-035 | Bonus | GET /bonificacion | Método | 405 | 405 | OK | `BonusModuleTest` |
| CP-036 | Bonus | No muta pulls/pity | Integridad | Sin cambios | OK | OK | `BonusModuleTest` |
| CP-037 | Bonus | Dos claims simultáneos | Concurrencia | Solo 1 acredita | OK | OK | `ConcurrencyBonusTest` MySQL |
| CP-040 | Identidad | Nuevo visitante crea player/cookie | Funcional | Crea player | OK | OK | `IdentitySessionTest` |
| CP-041 | Identidad | Token existente reutilizado | Funcional | No duplica | OK | OK | `IdentitySessionTest` |
| CP-042 | Identidad | Token desconocido | Seguridad | No secuestra; identidad nueva | Nueva identidad | OBS | OBS-001 |
| CP-043 | Identidad | Aislamiento A/B | Seguridad | Cada uno ve su saldo | OK | OK | `IdentitySessionTest` |
| CP-044 | Identidad | POST /tirar sin cookie | Funcional | Crea player y tira | OK | OK | `IdentitySessionTest` |
| CP-045 | Seguridad | Middleware CSRF en web | Configuración | Presente | OK | OK | `SecuritySessionTest` |
| CP-046 | Seguridad | Spoofing player_id/id/token | Seguridad | No afecta víctima | OK | OK | `SecuritySessionTest` |
| CP-047 | Seguridad | UUID forjado | Seguridad | No secuestra | OK | OK | `SecuritySessionTest` |
| CP-050 | Catálogo | Locked oculta imagen/extracto | Anti-spoiler | null/null | OK | OK | `CatalogAntiSpoilerTest` |
| CP-051 | Catálogo | Owned revela datos | Funcional | image/extract presentes | OK | OK | `CatalogAntiSpoilerTest` |
| CP-052 | Catálogo | Álbum incluye todos | Funcional | Todos presentes | OK | OK | `CatalogAntiSpoilerTest` |
| CP-053 | Catálogo | Stats por rareza | Cálculo | Correctos | OK | OK | `CatalogAntiSpoilerTest` |
| CP-060 | HTTP | Métodos inválidos | Validación | 405 | OK | OK | `HttpValidationTest` |
| CP-061 | HTTP | Ruta inexistente | Validación | 404 | OK | OK | `HttpValidationTest` |
| CP-062 | HTTP | Count masivo | Límite | Error, sin mutación | OK | OK | `HttpValidationTest` |
| CP-063 | HTTP | Count array/objeto | Validación | Error | OK | OK | `HttpValidationTest` |
| CP-064 | HTTP | Count boolean true | Validación | Rechazar | Aceptado como 1 | FALLA | BUG-004 |
| CP-065 | HTTP | Campos extra | Mass assignment | Ignorados | OK | OK | `HttpValidationTest` |
| CP-070 | Frontend | Búsqueda sin acentos | UX | Encuentra acentuados | No encuentra | FALLA | BUG-005 |
| CP-071 | Frontend | Animación salida modal | UX | Animar salida | Se corta | FALLA | BUG-006 |
| CP-072 | Frontend | ARIA card bloqueada | A11y | Nombre identificable | Genérico | FALLA | BUG-007 |
| CP-073 | Frontend | Responsive 375px | Responsive | Sin overflow | Overflow 53px | FALLA | BUG-008 |
| CP-080 | Importador | --fresh + --only | Validación | Error | OK | OK | `ImportCommandTest` |
| CP-081 | Importador | --only sin match | Validación | Error | OK | OK | `ImportCommandTest` |
| CP-082 | Importador | Curado sin wiki | Funcional | Crea desde config | OK | OK | `ImportCommandTest` |
| CP-083 | Importador | Wiki+imagen | Integración | Guarda personaje e imagen | OK | OK | `ImportCommandTest` |
| CP-084 | Importador | --missing conserva imagen | Idempotencia | No redescarga | OK | OK | `ImportCommandTest` |
| CP-085 | Importador | Missing article | Error handling | No crea | OK | OK | `ImportCommandTest` |
| CP-086 | Importador | --fresh reset global | Destructivo | Resetea todo | OK/OBS | OBS | OBS-007 |
| CP-090 | Rendimiento | Home query count | Perf | Acotado | 10 | OK | `PerformanceHealthTest` |
| CP-091 | Rendimiento | Album query count | Perf | Acotado | 8 | OK | `PerformanceHealthTest` |
| CP-092 | Rendimiento | Pull ×1/x10 queries | Perf | Acotado | 8/44 | OK | `PerformanceHealthTest` |
| CP-093 | Rendimiento | EXPLAIN pulls | BD | Sin filesort ideal | Using filesort | OBS | OBS-008 |