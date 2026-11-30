# 09 — Lo que funciona bien

## Economía y reglas
- **Cobro correcto:** tiradas ×1 y ×10 descuentan el precio configurado y registran `pulls` y `total_pulls`.
- **Validación de saldo:** saldo insuficiente y ×10 con 1 guaraní menos rechazan sin mutar saldo, `pity`, `pulls` ni colección.
- **Reembolsos:** duplicado común 20% y legendario 100% calculados correctamente según config.
- **Garantía:** el contador `pity` entrega legendario en la 12ª tirada y se resetea (comportamiento actual).
- **Sin duplicados en ×10:** con 10 personajes disponibles, la tirada múltiple entrega IDs únicos.
- **Concurrencia de pull:** dos procesos MySQL simultáneos con saldo exacto para una tirada resultan en 1 éxito y 1 rechazo; no hay doble cobro.

## Bonificación
- **Cooldown correcto:** rechaza antes del límite, acepta en el límite exacto y tras él.
- **Sin doble acreditación:** segundo reclamo en cooldown no cambia saldo.
- **Concurrencia:** dos claims simultáneos acreditan solo una vez.
- **Aislamiento de estado:** no altera `total_pulls`, `pity` ni crea pulls.

## Identidad / sesión
- **Aislamiento por cookie:** dos jugadores con tokens distintos ven saldos/estado propios.
- **PRG:** el resultado de tirada se expone por flash y se consume en la siguiente carga.
- **Recuperación:** token desconocido no secuestra jugador existente; genera identidad nueva.

## Catálogo / anti-spoiler
- **Política anti-spoiler en `toCard()`:** personajes bloqueados ocultan imagen y extracto; descubiertos los revelan.
- **Colección completa:** álbum incluye todo el catálogo, con orden por rareza/nombre.
- **Stats:** conteos por rareza y completion calculados correctamente.

## HTTP / validación
- Métodos inválidos devuelven 405; rutas inexistentes 404.
- `count` masivo, arrays y objetos anidados son rechazados sin mutar estado.
- Campos extra en payload no sobrescriben saldo/pity/reembolso.

## Importador
- `gacha:import` respeta `--fresh/--only` incompatibles y `--only` sin match.
- Soporta personajes curados sin Wikipedia.
- Con `Http::fake()`, importa datos, imagen y respeta `--missing`.
- `--fresh` resetea catálogo/progreso de forma consistente (aunque es destructivo; ver OBS-007).

## Frontend / DX
- `npm run build` pasa limpio.
- Componentes con estados útiles: fallback de imagen, toast con `aria-live`, limpieza de timers/listeners en overlays/bonus.
- Estructura de componentes separa presentación y coordinación en buena parte de Home/Album.