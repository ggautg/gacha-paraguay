# 10 — Plan de corrección

## Estado post-fix

| ID | Sev | Pri | Estado | Acción siguiente |
|---|---:|---:|---|---|
| BUG-008 | S3 | P2 | CORREGIDO | Agregar test E2E/visual de no-overflow 375px. |
| BUG-002 | S3 | P3 | CORREGIDO | Mantener test de regresión en suite. |
| BUG-003 | S3 | P3 | PARCIAL | Definir rotación/TTL/revocación y política HTTPS/proxy. |
| BUG-004 | S4 | P3 | CORREGIDO | Mantener validación estricta en futuros endpoints. |
| BUG-005 | S4 | P3 | CORREGIDO | Agregar test UI para búsqueda con acentos. |
| BUG-007 | S4 | P3 | CORREGIDO | Validar con NVDA/VoiceOver. |
| BUG-001 | S5 | P4 | CORREGIDO | Ninguna. |
| BUG-006 | S5 | P4 | CORREGIDO | Confirmar animación en navegador real. |
| OBS-007 | S3 | P3 | ABIERTO | Hacer `--fresh` más seguro en no interactivo; auditoría/backup. |
| OBS-008 | S4 | P4 | ABIERTO | Índice `(player_id,id)` o alinear query. |
| OBS-001 | S4 | P4 | ABIERTO | Rate limit/anti-abuso para creación de identidad. |
| OBS-002 | S4 | P4 | ABIERTO | Confirmar producto; ocultar `wiki_url` si se quiere. |
| OBS-006 | S4 | P4 | ABIERTO | Tests de 429/backoff con fake HTTP y sleep inyectable. |
| OBS-003/04/05/09 | S4-S5 | P4 | ABIERTO | Ajustes UX/A11y/BD menores. |

## Siguientes pasos

### Oleada 1 — Cierre de release
- Cerrar remanente BUG-003 (rotación/TTL/revocación/política).
- Mitigar OBS-007 (`--fresh` seguro en no interactivo, confirmación fuerte/auditoría).
- Smoke manual móvil real y verificación CSRF runtime en integración.

### Oleada 2 — Calidad
- Agregar tests UI/E2E para búsqueda con acentos, animación modal y no-overflow.
- Validar accesibilidad con lector de pantalla real.
- Atender OBS-008 con migración de índice si el volumen lo justifica.

## Criterio de aceptación de salida QA
- 0 bugs S1/S2/S3 confirmados abiertos.
- BUG-008 y BUG-002 siguen verificados.
- Sin overflow horizontal en 375px.
- Suite base + tests QA verdes.
- Política de cookie/identidad documentada.