# Guía rápida para resolver conflictos (docker-compose + schedulerService)

## 1) Conflicto en `docker-compose.yml`
Cuando aparezca conflicto en `EXTERNAL_DATA_URL`, usa **esta versión**:

```yaml
EXTERNAL_DATA_URL: http://web/php/system/dashboard-data.php
```

No uses `/cgi-bin/get_dashboard_data.py`; el stack actual centraliza Tado en `/php/system/dashboard-data.php`, con fallback a base de datos si Tado no está configurado o no responde.

---

## 2) Conflicto en `server/services/schedulerService.js`
Mantén siempre:

- `externalDataUrl` con fallback a `http://web/php/system/dashboard-data.php`
- `fetchAndUpdateExternalTemp()` con validación de `res.ok`
- parseo tolerante con `tempInt/temp1` y `humInt/hum1`
- sin bloques duplicados de `updateTemperatureLiving`
- sin marcadores `<<<<<<<`, `=======`, `>>>>>>>`

---

## 3) Comando para detectar conflictos antes de commit

```bash
./scripts/check-conflict-markers.sh
```

Si devuelve líneas, todavía tienes conflictos sin resolver.

---

## 4) Flujo recomendado para no pelearte con ramas “behind”

```bash
git checkout main
git pull origin main
git checkout -b fix/mi-cambio
# ... cambios ...
git add .
git commit -m "..."
git push -u origin fix/mi-cambio
```

Tras merge del PR:

```bash
git checkout main
git pull origin main
git branch -d fix/mi-cambio
git push origin --delete fix/mi-cambio
```
