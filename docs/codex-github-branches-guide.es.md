# Guía práctica: Codex + GitHub sin crear demasiadas ramas

Esta guía está pensada para tu flujo actual del repositorio `homeserver`.

## Objetivo
Tener **pocas ramas**, con nombres claros, y cerrar cada cambio rápido con un PR pequeño.

## Regla simple (la más importante)
- **1 rama por tarea concreta**.
- Cuando la tarea termina (mergeado el PR), **borra la rama**.
- Para la siguiente tarea, crea una rama nueva desde `main`.

---

## Flujo recomendado (paso a paso)

### 0) Antes de empezar
```bash
git checkout main
git pull origin main
```

### 1) Crea UNA rama para la tarea
Ejemplo con la tarea que acabas de hacer (Docker + MariaDB):
```bash
git checkout -b fix/docker-mariadb-port-and-php-ext
```

### 2) Haz solo cambios de esa tarea
En este caso, los cambios fueron:
- `docker-compose.yml`
- `docker/web/Dockerfile`
- `html/php/db.php`
- `html/gh/php/db.php`
- `html/exp/php/db.php`

### 3) Commits pequeños y con intención
```bash
git add docker-compose.yml docker/web/Dockerfile
git commit -m "docker: stop exposing mariadb 3306 and build custom php image"

git add html/php/db.php html/gh/php/db.php html/exp/php/db.php
git commit -m "php: default DB host to mariadb for container networking"
```

### 4) Sube rama y abre PR
```bash
git push -u origin fix/docker-mariadb-port-and-php-ext
```

### 5) Tras merge: limpia ramas
Local:
```bash
git checkout main
git pull origin main
git branch -d fix/docker-mariadb-port-and-php-ext
```
Remoto:
```bash
git push origin --delete fix/docker-mariadb-port-and-php-ext
```

---

## Cómo evitar que Codex “te llene” de ramas

Si usas Codex en modo que genera rama por defecto, aplica esta rutina:

1. **Reutiliza la misma rama mientras estés en la misma tarea**.
2. Si Codex abrió una rama nueva por error, vuelve a tu rama de trabajo:
   ```bash
   git checkout fix/docker-mariadb-port-and-php-ext
   ```
3. Si la rama accidental no tiene nada útil, elimínala:
   ```bash
   git branch -D nombre-rama-accidental
   ```
4. Si sí tiene cambios útiles, muévelos sin abrir otro PR:
   ```bash
   git checkout fix/docker-mariadb-port-and-php-ext
   git cherry-pick <sha-del-commit-util>
   git branch -D nombre-rama-accidental
   ```

---

## Convención de nombres (recomendada)
- `fix/...` para bugs
- `feat/...` para nuevas funciones
- `chore/...` para mantenimiento
- `docs/...` para documentación

Ejemplos:
- `fix/docker-mariadb-port-and-php-ext`
- `docs/codex-github-workflow`

---

## Checklist rápido antes de abrir PR
- [ ] ¿La rama sale de `main` actualizado?
- [ ] ¿El PR resuelve **una** cosa concreta?
- [ ] ¿Commits claros y pocos archivos “ruido”?
- [ ] ¿Tras merge se borrará la rama?

Con esta disciplina, normalmente tendrás solo: `main` + 1 rama activa.
