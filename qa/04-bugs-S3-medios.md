# 04 — Bugs S3 (Medios)

## BUG-008 — Overflow horizontal en móvil por chip de saldo en header
- **Severidad:** S3
- **Prioridad:** P2
- **Frecuencia:** Siempre en viewport estrecho con saldo visible
- **Tipo:** UI/Responsive
- **Estado:** CORREGIDO
- **Módulo:** Layout / Home / Álbum

### Ubicación
- `resources/js/Layouts/AppLayout.vue:72`

### Pasos para reproducir (original)
1. Levantar la app y abrir `/` o `/coleccion`.
2. Usar viewport 375x812 (móvil).
3. Observar el desplazamiento horizontal.

### Resultado esperado
La página no debe tener scroll horizontal; el header debe adaptarse al ancho móvil.

### Resultado actual (original)
La página desbordaba horizontalmente: `scrollWidth=428`, `clientWidth=375` (~53px), con `CoinChip` del header como elemento desbordante.

### Corrección aplicada
Se ocultó el `CoinChip` en el header para `<sm` usando `!hidden sm:!inline-flex`, evitando el conflicto con la clase base `inline-flex` del componente.

### Evidencia
- Pre-fix: Playwright smoke, capturas `qa/screenshots/home-375.png`, `qa/screenshots/album-375.png`, DOM `{"sw":428,"cw":375}`.
- Post-fix: Playwright 375x812 en `/` y `/coleccion` devolvió `{"sw":375,"cw":375}` tras rebuild.

### Impacto residual
En móvil ya no hay overflow; el saldo no se muestra en el header en `<sm` (queda visible en pantallas `sm+` y en los flujos donde ya se presenta). Se puede evaluar variante compacta móvil si producto lo requiere.

---

## BUG-002 — Garantía legendaria se degrada silenciosamente sin personajes 3★
- **Severidad:** S3
- **Prioridad:** P3
- **Frecuencia:** Rara (catálogo incompleto/corrupto)
- **Tipo:** Integridad de datos / Reglas de negocio
- **Estado:** CORREGIDO
- **Módulo:** Economía / GachaService

### Ubicación
- `app/Services/GachaService.php` — validación de pool legendario antes de mutar estado y guardas en `pickCharacter()`.

### Pasos para reproducir (original)
1. Configurar catálogo sin personajes `rarity=3`.
2. Forzar tasas para que la tirada sea legendaria/garantía.
3. Ejecutar tirada con `pity` en umbral.

### Resultado esperado
La app debe rechazar la tirada con error de configuración incompleta, sin cobrar ni alterar `pity`.

### Resultado actual (original)
La tirada entregaba un personaje no legendario (rareza real 1), el flujo se completaba y `pity` quedaba en 1.

### Corrección aplicada
Se valida la existencia de pool 3★ antes de ejecutar la tirada cuando la garantía está por caer; si no puede cumplirse, se lanza `ValidationException` y no se muta saldo/pity/pulls/colección. `pickCharacter()` ya no degrada una garantía 3★ a rarezas menores.

### Evidencia
- Pre-fix: `tests/QA/EconomyModuleTest.php::test_forced_legendary_falls_back_to_catalog_when_no_legendary_exists`.
- Post-fix: test renombrado/ajustado a `test_forced_legendary_without_legendary_catalog_rejects_without_mutating_state` — PASS en `tests/QA/EconomyModuleTest.php`.

### Impacto residual
Si falta configuración de catálogo, el usuario recibe error controlado; se mantiene la integridad económica.

---

## BUG-003 — Cookie de identidad sin endurecimiento explícito
- **Severidad:** S3
- **Prioridad:** P3
- **Frecuencia:** Rara / condicional al despliegue
- **Tipo:** Seguridad
- **Estado:** PARCIALMENTE CORREGIDO
- **Módulo:** Identidad anónima

### Ubicación
- `app/Http/Middleware/EnsurePlayer.php:46-56`

### Hallazgo original
La cookie `gacha_player` se encolaba solo con nombre, valor y minutos, sin flags explícitos.

### Corrección aplicada
Se encola con flags explícitos: `httpOnly=true`, `secure=$request->isSecure()`, `sameSite='lax'`, path `/`.

### Evidencia
- Revisión de código post-fix en `EnsurePlayer.php`.
- Pruebas de identidad/sesión QA siguen verdes.

### Riesgo residual
No se implementó rotación de token, revocación, acortamiento de TTL ni binding adicional. El token sigue siendo la identidad efectiva por larga duración.

### Recomendación pendiente
Definir política de expiración/rotación, invalidación ante sospecha y revisión de despliegue HTTPS/proxy para `secure`.

---

## OBS-007 — `gacha:import --fresh` borra progreso global
- **Severidad:** S3
- **Prioridad:** P3
- **Frecuencia:** Rara (uso administrativo)
- **Tipo:** Operación / Integridad operativa
- **Estado:** CONFIRMADO por código
- **Módulo:** Importador

### Ubicación
- `app/Console/Commands/ImportCharacters.php:82-101`

### Pasos para reproducir
1. Ejecutar `php artisan gacha:import --fresh`.
2. Confirmar prompt.

### Resultado esperado
Debe quedar muy claro el alcance destructivo; en automatizaciones no interactivas debería requerir confirmación explícita segura.

### Resultado actual
El comando borra `pulls`, `collection_entries`, `characters`, resetea todos los `players` y elimina imágenes `characters/*` del disco público.

### Evidencia
- Revisión de código.
- `tests/QA/ImportCommandTest.php::test_fresh_import_resets_catalog_and_player_progress` confirma el reset.

### Impacto
Ejecución accidental o mal automatizada destruye progreso de todos los jugadores.

### Workaround
Restringir acceso al comando, backups previos, no usar `--fresh` fuera de mantenimiento controlado.

### Recomendación
Exigir flag adicional fuerte en no interactivo (ej. `--force`), registrar auditoría y/o backup previo. Documentar como operación destructiva.