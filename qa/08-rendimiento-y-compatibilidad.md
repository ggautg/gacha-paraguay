# 08 — Rendimiento y compatibilidad

## Rendimiento

### Mediciones ejecutadas (ambiente local, datos pequeños)

| Escenario | Medición | Resultado | Umbral orientativo | Estado |
|---|---:|---:|---:|---|
| Home queries (30 chars, 10 pulls/entries) | 10 queries | OK | <=20 | OK |
| Álbum queries (84 chars, 20 owned) | 8 queries | OK | <=15 | OK |
| POST /tirar ×1 | 8 queries | OK | <=30 | OK |
| POST /tirar ×10 | 44 queries | OK | <=80 | OK |
| Home HTML payload (84 chars) | 2.377 bytes | OK | <500 KB | OK |
| Álbum HTML payload (84 chars) | 19.292 bytes | OK | <1.5 MB | OK |
| Build CSS app | 62.42 kB (11.52 gzip) | OK | Informativo | OK |
| Build JS app | 198.05 kB (68.73 gzip) | OK | Informativo | OK |

**Evidencia:** `tests/QA/PerformanceHealthTest.php`, salida `npm run build`.

### EXPLAIN (MySQL QA)

| Consulta | Plan observado | Observación |
|---|---|---|
| `SELECT * FROM pulls WHERE player_id=1 ORDER BY id DESC LIMIT 8` | usa `pulls_player_id_created_at_index`, **Using filesort** | OBS-008 |
| `SELECT * FROM characters WHERE rarity=3 ORDER BY name` | usa `characters_rarity_index`, **Using filesort** | OBS-009 (probable a escala) |

### No verificado
- Carga concurrente alta (k6/JMeter/Artillery no ejecutado).
- p95/p99 bajo red real.
- Perfil de memoria/CPU en servidor.
- Core Web Vitals reales.

## Compatibilidad / Responsive

### Smoke Playwright (Chromium)

| Viewport | Ruta | Resultado | Evidencia |
|---|---|---|---|
| 1366x768 | `/` | OK visual smoke, sin errores consola | `qa/screenshots/home-1366.png` |
| 375x812 | `/` | **FALLA** overflow horizontal | `qa/screenshots/home-375.png`, BUG-008 |
| 768x1024 | `/` | OK smoke | `qa/screenshots/home-768.png` |
| 1920x1080 | `/` | OK smoke | `qa/screenshots/home-1920.png` |
| 1366x768 | `/coleccion` | OK smoke | `qa/screenshots/album-1366.png` |
| 375x812 | `/coleccion` | **FALLA** overflow horizontal | `qa/screenshots/album-375.png`, BUG-008 |

**Consola JS:** sin errores en smoke (`consoleErrors=[]`).

### No verificado
- Firefox, WebKit, Safari iOS, Chrome Android real.
- Interacción táctil real, teclado móvil, zoom 200%, landscape.
- `prefers-reduced-motion` en navegador.
- Lector de pantalla real (NVDA/VoiceOver).