# 06 — Matriz de cobertura

## Leyenda
- **OK:** ejecutado con evidencia, sin defecto confirmado en ese caso.
- **FALLA:** defecto confirmado/probable.
- **PARCIAL:** cobertura incompleta o limitada por entorno/herramientas.
- **NO VERIFICADO:** no ejecutado.

## Matriz por módulo

| Módulo | Caso / área | Tipo | Resultado | Evidencia | Observación |
|---|---|---|---|---|---|
| Línea base | Instalar dependencias, migrar, build, tests base | Smoke/Regresión | OK | `composer install`, `npm ci`, `migrate`, `php artisan test` 10/55, `npm run build` 649 | BD QA `gacha_paraguay` creada vacía |
| Economía | Pull ×1 cobra precio correcto | Funcional | OK | `EconomyModuleTest` |  |
| Economía | Pull ×10 cobra precio múltiple | Funcional | OK | Feature base + QA |  |
| Economía | `count` inválido rechazado | Validación | OK | `EconomyModuleTest` |  |
| Economía | `count='1'` aceptado | Validación | OK | `EconomyModuleTest` |  |
| Economía | Saldo insuficiente no muta estado | Integridad | OK | `EconomyModuleTest` |  |
| Economía | Saldo nunca negativo | Límite | OK | `EconomyModuleTest` |  |
| Economía | Duplicado común reembolsa 20% | Cálculo | OK | `EconomyModuleTest` |  |
| Economía | Duplicado legendario reembolsa 100% | Cálculo | OK | `EconomyModuleTest` |  |
| Economía | Garantía en 12ª tirada | Regla | OK | `EconomyModuleTest`, BUG-001 corregido | README alineado |
| Economía | Garantía sin 3★ | Integridad/regla | OK (post-fix) | `EconomyModuleTest` actualizado, BUG-002 corregido | Rechaza sin mutar estado |
| Economía | ×10 sin repetir personajes cuando hay 10 | Regla | OK | `EconomyModuleTest` |  |
| Economía | Catálogo vacío no cobra | Integridad | OK | `EconomyModuleTest` |  |
| Economía | PRG flash se consume | Funcional | OK | `EconomyModuleTest` |  |
| Economía | Reenvío POST cobra dos veces | Idempotencia | OK por diseño | `EconomyModuleTest` | Riesgo de UX/doble submit |
| Economía | Concurrencia pull saldo justo | Concurrencia MySQL | OK | `ConcurrencyPullTest` 1/8 | `lockForUpdate` efectivo |
| Bonus | Disponible para jugador nuevo | Funcional | OK | `BonusModuleTest` |  |
| Bonus | Reclamo acredita, persiste timestamp, flash | Funcional | OK | `BonusModuleTest` |  |
| Bonus | Segundo reclamo en cooldown | Validación | OK | `BonusModuleTest` |  |
| Bonus | 1s antes cooldown rechazado | Límite | OK | `BonusModuleTest` |  |
| Bonus | Exacto en cooldown aceptado | Límite | OK | `BonusModuleTest` |  |
| Bonus | Reclamo tras cooldown | Funcional | OK | `BonusModuleTest` |  |
| Bonus | GET /bonificacion | Método | OK | `BonusModuleTest` | 405 |
| Bonus | No altera pulls/pity | Integridad | OK | `BonusModuleTest` |  |
| Bonus | Concurrencia doble claim | Concurrencia MySQL | OK | `ConcurrencyBonusTest` 1/6 |  |
| Identidad | Primera visita crea jugador/cookie | Funcional | OK | `IdentitySessionTest` |  |
| Identidad | Mismo token reutiliza jugador | Funcional | OK | `IdentitySessionTest` |  |
| Identidad | Token desconocido emite identidad nueva | Seguridad/abuso | OK/OBS | `IdentitySessionTest`, OBS-001 | Comportamiento con costo |
| Identidad | Aislamiento entre jugadores | Seguridad | OK | `IdentitySessionTest` |  |
| Identidad | POST sin cookie crea jugador y tira | Funcional | OK | `IdentitySessionTest` |  |
| Identidad | PRG revela una vez | Funcional | OK | `IdentitySessionTest` |  |
| Seguridad | CSRF middleware presente | Configuración | OK | `SecuritySessionTest` |  |
| Seguridad | CSRF 419 runtime | Seguridad | NO VERIFICADO | - | Runner desactiva CSRF |
| Seguridad | Spoofing player_id/token | Seguridad | OK | `SecuritySessionTest` |  |
| Seguridad | UUID forjado no secuestra | Seguridad | OK | `SecuritySessionTest` |  |
| Catálogo | Locked oculta imagen/extracto | Anti-spoiler | OK | `CatalogAntiSpoilerTest` |  |
| Catálogo | Owned revela imagen/extracto | Funcional | OK | `CatalogAntiSpoilerTest` |  |
| Catálogo | Álbum incluye todos | Funcional | OK | `CatalogAntiSpoilerTest` |  |
| Catálogo | Recent expone datos de pull propio | Funcional | OK | `CatalogAntiSpoilerTest` |  |
| Catálogo | Stats por rareza | Cálculo | OK | `CatalogAntiSpoilerTest` |  |
| Catálogo | Showcase solo owned | Funcional | OK | `CatalogAntiSpoilerTest` |  |
| Catálogo | wiki_url en locked | Producto | OBS | OBS-002 | Decisión de producto |
| HTTP | Métodos no permitidos | Validación | OK | `HttpValidationTest` |  |
| HTTP | Ruta inexistente 404 | Funcional | OK | `HttpValidationTest` |  |
| HTTP | count masivo rechazado | Límite | OK | `HttpValidationTest` |  |
| HTTP | count array/objeto rechazado | Validación | OK | `HttpValidationTest` |  |
| HTTP | `count=true` rechazado | Validación | OK (post-fix) | `HttpValidationTest` actualizado, BUG-004 corregido | Strict int/bool guard |
| HTTP | Campos extra ignorados | Mass assignment | OK | `HttpValidationTest` |  |
| Frontend | Build Vite | Smoke | OK | `npm run build` |  |
| Frontend | Búsqueda acentos | Funcional | OK (post-fix) | Código, BUG-005 corregido, build | Falta test UI dedicado |
| Frontend | Modal animación salida | UX | OK por código (post-fix) | Código, BUG-006 corregido, build | Falta verificación visual |
| Frontend | SR cards bloqueadas | Accesibilidad | OK por código (post-fix) | Código, BUG-007 corregido, build | Falta SR real |
| Frontend | Responsive 375/768/1366/1920 | Compatibilidad | OK/PARCIAL | Playwright 375px post-fix sin overflow, BUG-008 corregido | Solo Chromium; otros viewports no re-smokeados tras fix |
| Importador | Opciones inválidas | Validación | OK | `ImportCommandTest` |  |
| Importador | Curado sin wiki | Funcional | OK | `ImportCommandTest` |  |
| Importador | Fetch wiki + imagen | Integración fake | OK | `ImportCommandTest` |  |
| Importador | `--missing` no redescarga | Idempotencia | OK | `ImportCommandTest` |  |
| Importador | Artículo missing | Manejo error | OK | `ImportCommandTest` |  |
| Importador | `--fresh` reset | Destructivo | OK/OBS | `ImportCommandTest`, OBS-007 | Riesgo operativo |
| Importador | summarize | Formato | OK | `ImportCommandTest` |  |
| Rendimiento | Query counts acotados | Rendimiento | OK | `PerformanceHealthTest` | Bounded, no p95 |
| Rendimiento | EXPLAIN pulls | BD | OBS | EXPLAIN, OBS-008 | Using filesort |
| Rendimiento | Carga/stress | Rendimiento | NO VERIFICADO | - | Fuera de alcance seguro |