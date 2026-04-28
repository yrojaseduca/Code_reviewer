# Review Core

Servicio centralizado en Laravel para revisar merge requests o pull requests desde distintos repositorios usando una **especificación por proyecto**.

## Qué resuelve

- registra proyectos consumidores con sus reglas y exclusiones
- ejecuta revisiones sobre diffs recibidos por HTTP
- aplica reglas genéricas y reglas específicas por stack
- deja trazabilidad de cada ejecución en base de datos

## Flujo

1. Un proyecto consumidor registra su especificación en `POST /api/projects`.
2. Ese proyecto envía un diff al core en `POST /api/reviews`.
3. El core aplica reglas genéricas, reglas por stack y checks propios del proyecto.
4. El resultado devuelve hallazgos estructurados y además queda persistido en `review_runs`.

## Modelo de especificación

```json
{
  "key": "laravel-api",
  "name": "Laravel API",
  "stack": "laravel",
  "framework": "laravel",
  "provider": "gitlab",
  "repository": "acme/laravel-api",
  "ignore_patterns": ["vendor/**", "storage/**"],
  "rules": [
    "Revisar validaciones de request",
    "Detectar riesgos de seguridad en middleware"
  ],
  "checks": [
    {
      "name": "http-without-verifying",
      "needle": "Http::withoutVerifying(",
      "severity": "high",
      "message": "Desactivar la verificación TLS requiere revisión explícita.",
      "suggestion": "Mantén la verificación activa salvo un caso muy justificado."
    }
  ]
}
```

## Endpoints

| Método | Ruta | Uso |
|---|---|---|
| `POST` | `/api/projects` | Crea o actualiza la especificación de un proyecto |
| `GET` | `/api/projects/{key}` | Devuelve la especificación registrada |
| `POST` | `/api/reviews` | Ejecuta una revisión sobre un conjunto de cambios |

## Ejemplos listos

Hay dos perfiles de ejemplo en `examples/project-specs/`:

- `laravel-api.json`
- `vue-dashboard.json`

## Cómo lo usa otro proyecto

### Proyecto Laravel

1. Registra su spec:

```bash
curl -X POST http://review-core.test/api/projects \
  -H "Content-Type: application/json" \
  -d @examples/project-specs/laravel-api.json
```

2. Envía cambios a revisar:

```json
{
  "project_key": "laravel-api",
  "merge_request": {
    "id": "42",
    "title": "Add user import endpoint",
    "commit_sha": "abc123"
  },
  "changes": [
    {
      "path": "app/Http/Controllers/UserImportController.php",
      "diff": "@@ -10,0 +10,2 @@\n+$payload = $request->all();\n+dd($payload);"
    }
  ]
}
```

### Proyecto Vue

1. Registra su spec:

```bash
curl -X POST http://review-core.test/api/projects \
  -H "Content-Type: application/json" \
  -d @examples/project-specs/vue-dashboard.json
```

2. Envía cambios a revisar:

```json
{
  "project_key": "vue-dashboard",
  "merge_request": {
    "title": "Render announcement HTML"
  },
  "changes": [
    {
      "path": "src/components/AnnouncementCard.vue",
      "diff": "@@ -3,0 +3,2 @@\n+<div v-html=\"announcement.html\"></div>\n+console.log(announcement);"
    }
  ]
}
```

## Siguiente paso para subirlo a Git

Cuando quieras publicarlo como repo independiente, este proyecto ya queda preparado como **core centralizado**. Solo necesitarás inicializar Git en esta carpeta, crear el remoto y hacer el primer push.
