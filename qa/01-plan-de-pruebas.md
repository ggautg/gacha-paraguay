# 01 — Plan de pruebas

## 1. Objetivo
Validar el comportamiento funcional, la integridad económica, la seguridad básica, la persistencia, la UI y el rendimiento básico de Gacha Guaraní, identificando defectos reproducibles sin modificar código de aplicación.

## 2. Alcance

### Incluido
- Rutas web: `/`, `/tirar`, `/bonificacion`, `/coleccion`, `/up`.
- Economía: saldo, precios ×1/×10, reembolsos, `pity`, límite de saldo.
- Bonificación: cooldown 8h, doble reclamo, concurrencia.
- Identidad anónima por cookie `gacha_player`, PRG/flash.
- Catálogo y anti-spoiler: `toCard`, colección, vitrina, historial reciente.
- Validación HTTP: métodos, payloads inválidos, campos extra.
- Importador `gacha:import` con `Http::fake()`.
- Migraciones up/down/up en BD QA MySQL.
- Rendimiento básico: conteo de queries, tamaño de payload, EXPLAIN.
- Responsive smoke: Playwright Chromium en 375/768/1366/1920.

### Excluido / no verificado
- Producción y datos reales.
- Carga masiva/stress/soak.
- E2E completo con navegador real móvil/Safari/Firefox.
- Accesibilidad con NVDA/VoiceOver real.
- Pentest profundo, fuzzing, WAF/TLS/proxy real.
- Importación real contra Wikipedia.

## 3. Entorno

| Componente | Valor |
|---|---|
| SO | Windows (win32) |
| PHP | 8.3.36 |
| Composer | 2.10.2 |
| Laravel | 13.38.0 |
| Node / npm | 26.13.0 / 11.20.0 |
| MySQL | 8.0.35 |
| BD QA MySQL | `gacha_paraguay` (creada vacía en esta auditoría) |
| BD funcional tests | SQLite `:memory:` por `phpunit.xml` |
| Navegador smoke | Playwright Chromium 159.0.8154.6 |

## 4. Estrategia

| Tipo | Aplicación |
|---|---|
| Funcional | Casos positivos/negativos por módulo. |
| Límites | count inválido, cooldown boundary, saldo justo/insuficiente. |
| Integridad BD | asserts en `players`, `pulls`, `collection_entries`. |
| Concurrencia | Dos procesos PHP reales contra MySQL para pull y bonus. |
| Seguridad básica | CSRF middleware presente, spoofing de IDs/cookies, aislamiento. |
| Regresión | Suite base `tests/Feature/GachaTest.php`. |
| Rendimiento básico | `DB::listen`, tamaño respuesta, EXPLAIN. |
| Compatibilidad | Playwright screenshots/smoke en 4 viewports. |

## 5. Priorización por riesgo

| Prioridad | Módulo | Riesgo | Motivo |
|---:|---|---|---|
| 1 | Economía/tiradas | Crítico | Muta saldo, historial y colección. |
| 2 | Bonificación/cooldown | Crítico | Dinero gratis o pérdida de reclamo. |
| 3 | Identidad/sesión/PRG | Alto | Aislamiento de jugador y duplicidad por reenvío. |
| 4 | Catálogo/anti-spoiler | Alto | Fuga de datos rompe mecánica. |
| 5 | HTTP/validación | Alto | Inputs inesperados y superficie de abuso. |
| 6 | Frontend Vue | Medio | UX, accesibilidad, estados visuales. |
| 7 | Importador/migraciones | Medio | Integridad de catálogo y reset destructivo. |
| 8 | Rendimiento/salud | Medio | Degradación con volumen. |
| 9 | Responsive/compatibilidad | Medio | Usabilidad móvil. |

## 6. Criterios de entrada
- Dependencias instaladas.
- `.env` local configurado.
- BD QA aislada/confirmada.
- Línea base ejecutada.

## 7. Criterios de salida
- Casos ejecutados con evidencia.
- Hallazgos con ID, severidad, prioridad, frecuencia, estado, pasos, esperado/actual, evidencia e impacto.
- Matriz de cobertura.
- Veredicto final.

## 8. Entregables
Archivos `qa/00` a `qa/11`, capturas en `qa/screenshots/`, pruebas QA en `tests/QA/`.

## 9. Restricciones cumplidas
- No se corrigió código de aplicación.
- No se usaron datos de producción; `gacha_paraguay` no existía y fue creada vacía.
- Credenciales no incluidas en reportes.