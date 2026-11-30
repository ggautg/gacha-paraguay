# 05 — Bugs S4/S5 (Menores)

## S4 — Bajos

### BUG-004 — `count=true` es aceptado como tirada ×1
- **Severidad:** S4 | **Prioridad:** P3 | **Frecuencia:** Rara | **Tipo:** Validación | **Estado:** CORREGIDO
- **Ubicación:** `app/Http/Controllers/GachaController.php`
- **Pasos (original):** POST `/tirar` con `count=true`.
- **Esperado:** Rechazar tipo booleano; aceptar solo 1 o 10.
- **Actual (original):** Se cobraba 1 tirada y se creaba 1 pull.
- **Corrección:** Validación estricta por closure: rechaza bool/no-int y solo permite 1 o `multi_pull`.
- **Evidencia:** `tests/QA/HttpValidationTest.php::test_pull_rejects_boolean_true_as_count` PASS; suite QA HTTP/Economía verde.

### BUG-005 — Búsqueda de colección no normaliza acentos
- **Severidad:** S4 | **Prioridad:** P3 | **Frecuencia:** Frecuente | **Tipo:** UI/Funcional | **Estado:** CORREGIDO
- **Ubicación:** `resources/js/pages/Album.vue`
- **Pasos (original):** En colección, buscar `jose`, `rodriguez` o `parana`.
- **Esperado:** Encontrar “José…”, “Rodríguez…”, “Paraná…”.
- **Actual (original):** Comparación con `toLowerCase()` sin normalizar diacríticos.
- **Corrección:** `normalizeText()` usa `NFD` + remoción de `\p{Diacritic}` en término y campos.
- **Evidencia:** Revisión de código + `npm run build` OK. Pendiente prueba automatizada de UI.

### BUG-007 — Tarjetas bloqueadas tienen `aria-label` genérico
- **Severidad:** S4 | **Prioridad:** P3 | **Frecuencia:** Siempre | **Tipo:** Accesibilidad | **Estado:** CORREGIDO (NO VERIFICADO con SR real)
- **Ubicación:** `resources/js/Components/CharacterCard.vue:33`
- **Pasos (original):** Navegar colección con lector de pantalla sobre cartas no descubiertas.
- **Esperado:** Anunciar qué figura bloqueada está enfocada.
- **Actual (original):** `aria-label="Ver figura sin descubrir"` para todas las bloqueadas.
- **Corrección:** `aria-label` incluye nombre: `Ver figura sin descubrir: ${character.name}`.
- **Evidencia:** Revisión de código + build. Falta validación con NVDA/VoiceOver.

### OBS-001 — Token desconocido crea nueva identidad con saldo inicial
- **Severidad:** S4 | **Prioridad:** P4 | **Frecuencia:** Rara | **Tipo:** Abuso/Reglas | **Estado:** CONFIRMADO como comportamiento
- **Ubicación:** `app/Http/Middleware/EnsurePlayer.php:37-47`
- **Evidencia:** `tests/QA/IdentitySessionTest.php::test_unknown_token_is_discarded_and_a_fresh_identity_is_issued`.
- **Impacto:** Posible inflación de filas `players` y saldo inicial por identidades nuevas automatizadas.
- **Recomendación:** Rate limit/huella de creación, limpieza de inactivos, diferir creación.

### OBS-002 — `wiki_url` visible en figuras bloqueadas
- **Severidad:** S4 | **Prioridad:** P4 | **Frecuencia:** Siempre | **Tipo:** Producto/anti-spoiler | **Estado:** CONFIRMADO como comportamiento
- **Ubicación:** `app/Models/Character.php:97`
- **Evidencia:** `tests/QA/CatalogAntiSpoilerTest.php` valida `wiki_url` presente en locked card.
- **Impacto:** Bajo; el nombre ya es visible, pero el link permite salir a Wikipedia antes de descubrir.
- **Recomendación:** Confirmar intención; si se desea anti-spoiler estricto, ocultar URL hasta `owned`.

### OBS-003 — Revelado ×10 no muestra extractos
- **Severidad:** S4 | **Prioridad:** P4 | **Frecuencia:** Siempre en ×10 | **Tipo:** UX/Producto | **Estado:** NO VERIFICADO como defecto (posible decisión)
- **Ubicación:** `resources/js/Components/PullReveal.vue:131-136`
- **Impacto:** Menos información educativa tras tirada múltiple.
- **Recomendación:** Confirmar con producto; si se desea, mostrar extracto en detalle expandible.

### OBS-004 — ThemePicker popover sin focus trap/dialog
- **Severidad:** S4 | **Prioridad:** P4 | **Frecuencia:** Ocasional | **Tipo:** Accesibilidad | **Estado:** NO VERIFICADO en navegador
- **Ubicación:** `resources/js/Components/ThemePicker.vue`
- **Impacto:** Navegación por teclado puede salir del popover.
- **Recomendación:** Evaluar patrón ARIA de menu/dialog o focus trap ligero.

### OBS-006 — Reintentos de importación no ejercitados con 429/5xx reales
- **Severidad:** S4 | **Prioridad:** P4 | **Frecuencia:** Desconocida | **Tipo:** Cobertura/Resiliencia | **Estado:** NO VERIFICADO
- **Ubicación:** `app/Console/Commands/ImportCharacters.php:229-354`
- **Impacto:** Falta evidencia automatizada de backoff ante rate limit/fallas.
- **Recomendación:** Agregar tests con `Http::fake()` secuencial y abstraer sleep para no demorar suite.

### OBS-008 — Índice de pulls no cubre `ORDER BY id DESC`
- **Severidad:** S4 | **Prioridad:** P4 | **Frecuencia:** Escala con volumen | **Tipo:** Rendimiento BD | **Estado:** CONFIRMADO por EXPLAIN
- **Ubicación:** `app/Http/Controllers/GachaController.php:41`, `database/migrations/2026_10_23_000001_create_gachapon_tables.php:55`
- **Evidencia:** EXPLAIN sobre `pulls` usa `pulls_player_id_created_at_index` con `Using filesort`.
- **Impacto:** Costo extra con historiales grandes.
- **Recomendación:** Índice `(player_id, id)` o alinear orden con índice existente.

## S5 — Cosméticos/menores

### BUG-001 — README contradice la garantía real (12ª vs 13ª)
- **Severidad:** S5 | **Prioridad:** P4 | **Frecuencia:** Siempre | **Tipo:** Documentación/UI | **Estado:** CORREGIDO
- **Ubicación:** `README.md:23`.
- **Corrección:** Texto alineado a “la 12ª lo garantiza”.
- **Evidencia:** `README.md` + prueba existente `test_guarantee_fires_on_the_twelfth_pull`.

### BUG-006 — Modal de personaje pierde animación de salida
- **Severidad:** S5 | **Prioridad:** P4 | **Frecuencia:** Siempre | **Tipo:** UI/UX | **Estado:** CORREGIDO (NO VERIFICADO visualmente)
- **Ubicación:** `resources/js/Components/CharacterModal.vue`
- **Corrección:** Se conserva `displayed` y se limpia en `@after-leave`, manteniendo el contenido durante la transición de salida.
- **Evidencia:** Revisión de código + build. Falta confirmación visual/E2E.

### OBS-005 — Icono de EmptyState leído por SR
- **Severidad:** S5 | **Prioridad:** P4 | **Frecuencia:** Ocasional | **Tipo:** Accesibilidad | **Estado:** CONFIRMADO por código
- **Ubicación:** `resources/js/Components/EmptyState.vue:19-21`
- **Impacto:** SR puede leer “?” sin valor semántico.
- **Recomendación:** Marcar icono decorativo con `aria-hidden="true"`.

### OBS-009 — Orden compuesto del álbum puede hacer filesort a escala
- **Severidad:** S5 | **Prioridad:** P4 | **Frecuencia:** Escala | **Tipo:** Rendimiento BD | **Estado:** PROBABLE
- **Ubicación:** `app/Http/Controllers/AlbumController.php:35-36`
- **Impacto:** Despreciable con 84 filas; posible costo con catálogo grande.
- **Recomendación:** Índice `(rarity, name)` si escala.