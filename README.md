# TODO List API (Laravel + MariaDB + Swagger/OpenAPI)

API REST simple (CRUD de tareas) hecha con **PHP + Laravel**, dependencias gestionadas con **Composer**, base de datos **MariaDB** con usuario dedicado (no se usa `root` desde la app) y documentación **Swagger/OpenAPI** expuesta por HTTP. Se ejecuta en **2 contenedores** (app y base de datos) con **Docker Compose** o **Kubernetes** (local y AKS).

## Contenido

- [Arquitectura](#arquitectura)
- [Versiones](#versiones)
- [Estructura del repositorio](#estructura-del-repositorio)
- [Endpoints](#endpoints)
- [Opción A: Docker Compose](#opción-a-docker-compose)
- [Opción B: Kubernetes local](#opción-b-kubernetes-local-minikube--kind--docker-desktop)
- [Opción C: Kubernetes en Azure (AKS)](#opción-c-kubernetes-en-azure-aks)
- [Probar la API](#probar-la-api)
- [Seguridad y notas](#seguridad-y-notas)
- [Troubleshooting](#troubleshooting)

## Arquitectura

```mermaid
flowchart LR
    C[Cliente / navegador] -->|HTTP :8080 compose / :80 LB AKS| APP

    subgraph Contenedor 1 - todo-app
        APP[FrankenPHP/Caddy + PHP 8.3 - Alpine<br/>Laravel 12 API<br/>l5-swagger]
    end

    subgraph Contenedor 2 - todo-db
        DB[(MariaDB 11.4<br/>tabla tasks + 3 filas de prueba)]
    end

    APP -->|TCP 3306<br/>usuario todo_user| DB
    DB --- V[(Volumen / PVC<br/>/var/lib/mysql)]
```

| Componente | Imagen (Dockerfile) | Descripción |
|---|---|---|
| `todo-app` | [`Dockerfile.app`](Dockerfile.app) | `dunglas/frankenphp:1-php8.3-alpine` (servidor Caddy + PHP en un solo proceso, base Alpine). En el build ejecuta `composer create-project laravel/laravel:^12.0`, instala `darkaonline/l5-swagger`, copia el código de [`src/`](src) y genera `api-docs.json`. Al arrancar espera a la BD y ejecuta `php artisan migrate`. |
| `todo-db` | [`Dockerfile.db`](Dockerfile.db) | `mariadb:11.4` + script [`db/init/01-tasks.sql`](db/init/01-tasks.sql) que crea la tabla `tasks` y carga **3 tareas de prueba** (solo en el primer arranque con volumen vacío). |

Notas de diseño:

- La BD se crea con `MARIADB_DATABASE`, `MARIADB_USER` y `MARIADB_PASSWORD`; ese usuario solo tiene permisos sobre esa base. La contraseña `root` existe solo para administrar el contenedor y **la app no la usa**.
- La migración de Laravel es idempotente (`Schema::hasTable`), por lo que funciona tanto con la BD precargada como con una BD vacía.
- Toda la configuración (credenciales, `APP_KEY`, host de BD) llega por variables de entorno; la imagen no contiene secretos.
- La imagen de la app usa Alpine (FrankenPHP). La de la BD usa la imagen oficial `mariadb`, que no tiene variante Alpine (está basada en Ubuntu); se mantiene porque trae el entrypoint que crea la base, el usuario y ejecuta los scripts de `db/init`.
- **Cómo lee Compose el `.env`:** Docker Compose carga automáticamente el archivo `.env` ubicado en el *directorio del proyecto* (por defecto, la carpeta donde está `docker-compose.yml`, aquí `docker-compose/`). Esos valores se usan para **interpolar** las expresiones `${VAR}` del YAML (p. ej. `${DB_PASSWORD}`, `${APP_PORT}`); no se pasan automáticamente al contenedor, solo llegan los que el YAML declara en `environment:`. Funciona aunque ejecutes `docker compose -f docker-compose/docker-compose.yml up` desde la raíz. Para usar otro archivo: `docker compose --env-file otro.env up`. Verifica los valores resueltos con `docker compose config`.

## Versiones

| Herramienta | Versión |
|---|---|
| PHP | 8.3 (`dunglas/frankenphp:1-php8.3-alpine`, FrankenPHP 1.x / Caddy 2.x) |
| Composer | 2.8 |
| Laravel | 12.x (`laravel/laravel:^12.0`) |
| L5-Swagger (`darkaonline/l5-swagger`) | 12.x (swagger-php 7.x, Swagger UI 5.x) |
| MariaDB | 11.4 LTS |
| Docker Engine / Docker Compose | 24+ / Compose v2 (`docker compose`) |
| Kubernetes / kubectl | 1.30+ |
| Minikube / kind (opcionales, local) | 1.33+ / 0.23+ |
| Azure CLI (AKS) | 2.60+ |

## Estructura del repositorio

```
.
├── Dockerfile.app            # Imagen de la API (PHP + Laravel + Composer)
├── Dockerfile.db             # Imagen de MariaDB con esquema y datos de prueba
├── .dockerignore
├── db/init/01-tasks.sql      # Tabla tasks + 3 tareas de prueba
├── src/                      # Código propio que se superpone al skeleton de Laravel
│   ├── app/Http/Controllers/ # Controller (info OpenAPI) y TaskController (CRUD)
│   ├── app/Models/Task.php
│   ├── bootstrap/app.php     # Habilita routes/api.php y errores JSON
│   ├── database/migrations/
│   ├── routes/               # api.php (CRUD) y web.php (redirige a Swagger)
│   └── docker/               # entrypoint.sh y Caddyfile
├── docker-compose/
│   ├── docker-compose.yml
│   └── .env                  # Credenciales y puerto (editar)
└── kubernetes/
    ├── namespace.yaml
    ├── secret.yaml           # Credenciales (editar)
    ├── db.yaml               # PVC + Deployment + Service de MariaDB
    ├── app.yaml              # ConfigMap + Deployment + Service (LoadBalancer) de la API
    └── kustomization.yaml    # Aplica todo y define las imágenes
```

## Endpoints

| Método | Ruta | Descripción |
|---|---|---|
| GET | `/api/tasks` | Lista tareas (`?completed=true\|false` para filtrar) |
| POST | `/api/tasks` | Crea tarea (`title` obligatorio, `description`, `completed`) |
| GET | `/api/tasks/{id}` | Obtiene una tarea |
| PUT/PATCH | `/api/tasks/{id}` | Actualiza una tarea |
| DELETE | `/api/tasks/{id}` | Elimina una tarea |
| GET | `/api/documentation` | **Swagger UI** |
| GET | `/docs` | **Especificación OpenAPI** (JSON, `api-docs.json`) |
| GET | `/up` | Healthcheck |

---

## Opción A: Docker Compose

Requisitos: Docker Engine con Compose v2.

1. Entrar a la carpeta de compose:
   ```bash
   cd docker-compose
   ```
2. (Recomendado) Editar `.env` y cambiar `DB_PASSWORD`, `DB_ROOT_PASSWORD` y `APP_KEY`. Para generar un `APP_KEY` válido:
   ```bash
   echo "base64:$(openssl rand -base64 32)"
   ```
   En PowerShell:
   ```powershell
   $b = New-Object byte[] 32; [Security.Cryptography.RandomNumberGenerator]::Fill($b); "base64:" + [Convert]::ToBase64String($b)
   ```
3. Construir las imágenes y levantar los contenedores:
   ```bash
   docker compose up -d --build
   ```
   El primer build descarga Laravel con Composer (varios minutos).
4. Verificar el estado (la BD debe quedar `healthy` y la app `running`):
   ```bash
   docker compose ps
   docker compose logs -f app
   ```
5. Abrir:
   - Swagger UI: <http://localhost:8080/api/documentation>
   - OpenAPI JSON: <http://localhost:8080/docs>
   - API: <http://localhost:8080/api/tasks> (devuelve las 3 tareas de prueba)
6. Detener:
   ```bash
   docker compose down        # conserva los datos (volumen db_data)
   docker compose down -v     # borra también los datos; el próximo arranque recarga las 3 tareas
   ```

> El script `db/init` solo se ejecuta cuando el volumen está vacío. Si cambias el SQL, usa `docker compose down -v`.

---

## Opción B: Kubernetes local (Minikube / kind / Docker Desktop)

Requisitos: Docker, `kubectl` y uno de: Minikube, kind o el Kubernetes de Docker Desktop.

1. Construir las imágenes desde la **raíz** del repo:
   ```bash
   docker build -f Dockerfile.app -t todo-app:1.0.0 .
   docker build -f Dockerfile.db  -t todo-db:1.0.0 .
   ```
2. Crear el cluster (si no existe) y cargar las imágenes según tu herramienta:

   **Minikube**
   ```bash
   minikube start
   minikube image load todo-app:1.0.0
   minikube image load todo-db:1.0.0
   ```
   **kind**
   ```bash
   kind create cluster --name todo
   kind load docker-image todo-app:1.0.0 todo-db:1.0.0 --name todo
   ```
   **Docker Desktop**: habilitar Kubernetes en *Settings → Kubernetes*; las imágenes locales ya están disponibles.

3. (Recomendado) Editar `kubernetes/secret.yaml` con tus credenciales.
4. Aplicar los manifiestos:
   ```bash
   kubectl apply -k kubernetes/
   ```
5. Esperar a que estén listos:
   ```bash
   kubectl -n todo get pods -w
   kubectl -n todo rollout status deploy/todo-db
   kubectl -n todo rollout status deploy/todo-app
   ```
6. Acceder a la app (el Service es `LoadBalancer`; en local lo más simple es port-forward):
   ```bash
   kubectl -n todo port-forward svc/todo-app 8080:80
   ```
   - Swagger UI: <http://localhost:8080/api/documentation>
   - API: <http://localhost:8080/api/tasks>

   (En Minikube también sirve `minikube service todo-app -n todo --url` o `minikube tunnel`.)
7. Limpiar:
   ```bash
   kubectl delete -k kubernetes/
   ```

---

## Opción C: Kubernetes en Azure (AKS)

En AKS las imágenes deben estar en un registro accesible por el cluster; aquí se usa **Azure Container Registry (ACR)**. Con `az acr build` no necesitas Docker local.

Requisitos: Azure CLI (`az login`), `kubectl` (`az aks install-cli`) y una suscripción activa.

1. Variables (ajusta los nombres; `ACR_NAME` debe ser único globalmente, solo minúsculas y números):
   ```bash
   RG=rg-todo
   LOCATION=eastus
   ACR_NAME=todoacr$RANDOM
   AKS_NAME=aks-todo
   ```
2. Crear grupo de recursos y ACR:
   ```bash
   az group create -n $RG -l $LOCATION
   az acr create -g $RG -n $ACR_NAME --sku Basic
   ```
3. Construir y publicar las imágenes en ACR (desde la **raíz** del repo):
   ```bash
   az acr build -r $ACR_NAME -t todo-app:1.0.0 -f Dockerfile.app .
   az acr build -r $ACR_NAME -t todo-db:1.0.0  -f Dockerfile.db  .
   ```
4. Crear el cluster AKS con acceso de lectura al ACR:
   ```bash
   az aks create -g $RG -n $AKS_NAME --node-count 2 --generate-ssh-keys --attach-acr $ACR_NAME
   ```
   (Si el AKS ya existe: `az aks update -g $RG -n $AKS_NAME --attach-acr $ACR_NAME`.)
5. Obtener credenciales y comprobar conexión:
   ```bash
   az aks get-credentials -g $RG -n $AKS_NAME
   kubectl get nodes
   ```
6. Apuntar las imágenes al ACR. Edita `kubernetes/kustomization.yaml` y cambia `newName`:
   ```yaml
   images:
     - name: todo-app
       newName: <ACR_NAME>.azurecr.io/todo-app
       newTag: 1.0.0
     - name: todo-db
       newName: <ACR_NAME>.azurecr.io/todo-db
       newTag: 1.0.0
   ```
   O, con la CLI de `kustomize`:
   ```bash
   cd kubernetes
   kustomize edit set image todo-app=$ACR_NAME.azurecr.io/todo-app:1.0.0 todo-db=$ACR_NAME.azurecr.io/todo-db:1.0.0
   cd ..
   ```
7. **Cambiar las credenciales** en `kubernetes/secret.yaml` (o crear el Secret por CLI y quitarlo del kustomization). Genera un `APP_KEY` nuevo (ver Opción A, paso 2).
8. Desplegar:
   ```bash
   kubectl apply -k kubernetes/
   kubectl -n todo get pods -w
   ```
9. Obtener la IP pública (el Service `LoadBalancer` tarda 1–3 minutos en asignarla):
   ```bash
   kubectl -n todo get svc todo-app -w
   ```
   Cuando aparezca `EXTERNAL-IP`:
   - Swagger UI: `http://<EXTERNAL-IP>/api/documentation`
   - API: `http://<EXTERNAL-IP>/api/tasks`
10. Eliminar los recursos cuando termines (evita costos):
    ```bash
    kubectl delete -k kubernetes/
    az group delete -n $RG --yes --no-wait
    ```

El PVC `todo-db-data` usa la StorageClass por defecto de AKS (disco Azure administrado, `ReadWriteOnce`).

---

## Probar la API

Con la app en `http://localhost:8080` (ajusta host/puerto; en PowerShell usa `curl.exe` o `Invoke-RestMethod`):

```bash
# Listar (devuelve las 3 tareas de prueba)
curl http://localhost:8080/api/tasks

# Crear
curl -X POST http://localhost:8080/api/tasks \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"title":"Nueva tarea","description":"Desde curl"}'

# Obtener / actualizar / eliminar
curl http://localhost:8080/api/tasks/1
curl -X PATCH http://localhost:8080/api/tasks/2 -H "Content-Type: application/json" -d '{"completed":true}'
curl -X DELETE http://localhost:8080/api/tasks/3 -i
```

También puedes probar todo desde Swagger UI (`/api/documentation`) con el botón *Try it out*.

## Seguridad y notas

- Las credenciales en `docker-compose/.env` y `kubernetes/secret.yaml` son **de ejemplo**: cámbialas y no las subas a un repositorio público. En AKS lo recomendable es Azure Key Vault con el *CSI Secrets Store driver*.
- La API y Swagger UI no tienen autenticación (es una API simple de demostración). Para producción añade autenticación (p. ej. Laravel Sanctum) y restringe `/api/documentation`.
- MariaDB corre con 1 réplica y un volumen; para producción en Azure considera Azure Database for MySQL/MariaDB-compatible o un operador de BD con backups.
- La app usa 1 réplica porque el entrypoint ejecuta las migraciones al arrancar; para escalar, mueve las migraciones a un Job de Kubernetes.

## Troubleshooting

| Síntoma | Causa / solución |
|---|---|
| La app reinicia con "La base de datos no esta disponible" | Revisa `docker compose logs db` / `kubectl -n todo logs deploy/todo-db`; credenciales distintas entre app y BD. |
| Cambié usuario/clave y no aplica | La BD solo inicializa usuarios con el volumen vacío: `docker compose down -v` o borra el PVC (`kubectl -n todo delete pvc todo-db-data`). |
| `ImagePullBackOff` en Kubernetes | Local: carga las imágenes en el cluster (`minikube image load` / `kind load`). AKS: revisa `--attach-acr` y el `newName` en `kustomization.yaml`. |
| `EXTERNAL-IP` queda en `<pending>` en local | Normal sin balanceador: usa `kubectl port-forward`. |
| Puerto 8080 ocupado | Cambia `APP_PORT` en `docker-compose/.env`. |
| Swagger no muestra cambios en la API | La documentación se genera en el build de la imagen; reconstruye con `docker compose up -d --build`. |
