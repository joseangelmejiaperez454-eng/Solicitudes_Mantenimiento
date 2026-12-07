# Modelo Entidad-Relación — Plataforma de Solicitudes de Mantenimiento

Diagrama generado a partir de la **Sección 4.5 (Requisitos de datos)** del `SRS_Plataforma_de_Solicitudes_de_Mantenimiento.docx` (v1.0).  
Contiene las **10 tablas del dominio** (más las tablas estándar `notifications` y `jobs` de Laravel para notificaciones y colas).

> **Nota de lectura:**  
> - Todas las tablas tienen clave primaria `id` (`bigint`) y marcas de tiempo `created_at` / `updated_at`, excepto `historial_solicitudes` que solo tiene `created_at` (registro de solo inserción).  
> - `solicitudes` utiliza borrado lógico (`deleted_at`).

```mermaid
erDiagram
    roles {
        bigint id PK
        string nombre UK
        timestamp created_at
        timestamp updated_at
    }

    users {
        bigint id PK
        bigint role_id FK
        string name
        string email UK
        string password
        string telefono
        boolean activo
        timestamp created_at
        timestamp updated_at
    }

    ubicaciones {
        bigint id PK
        bigint parent_id FK "nullable"
        string nombre
        boolean activa
        timestamp created_at
        timestamp updated_at
    }

    categorias {
        bigint id PK
        string nombre UK
        boolean activa
        timestamp created_at
        timestamp updated_at
    }

    prioridades {
        bigint id PK
        string nombre
        integer nivel
        integer horas_limite
        boolean activa
        timestamp created_at
        timestamp updated_at
    }

    estados {
        bigint id PK
        string nombre
        string slug
        integer orden
        boolean es_final
        timestamp created_at
        timestamp updated_at
    }

    solicitudes {
        bigint id PK
        string codigo UK "MNT-AAAA-NNNNN"
        bigint solicitante_id FK
        bigint tecnico_id FK "nullable"
        bigint registrada_por_id FK "nullable"
        bigint categoria_id FK
        bigint ubicacion_id FK
        bigint prioridad_id FK
        bigint prioridad_sugerida_id FK "nullable"
        bigint estado_id FK
        string titulo
        text descripcion
        text solucion "nullable"
        datetime fecha_limite
        datetime asignada_at "nullable"
        datetime resuelta_at "nullable"
        datetime cerrada_at "nullable"
        tinyint calificacion "nullable (1-5)"
        string comentario_calificacion "nullable"
        datetime alerta_por_vencer_at "nullable"
        datetime alerta_vencida_at "nullable"
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at "nullable (SoftDeletes)"
    }

    comentarios {
        bigint id PK
        bigint solicitud_id FK
        bigint user_id FK
        text contenido
        boolean es_interno
        timestamp created_at
        timestamp updated_at
    }

    adjuntos {
        bigint id PK
        bigint solicitud_id FK
        bigint comentario_id FK "nullable"
        bigint user_id FK
        string nombre_original
        string ruta
        string mime_type
        bigint tamano
        timestamp created_at
        timestamp updated_at
    }

    historial_solicitudes {
        bigint id PK
        bigint solicitud_id FK
        bigint user_id FK "nullable (sistema)"
        string evento
        string valor_anterior
        string valor_nuevo
        text nota
        timestamp created_at "sin updated_at"
    }

    roles ||--o{ users : "tiene"
    ubicaciones o|--o{ ubicaciones : "padre (parent_id)"

    users ||--o{ solicitudes : "crea (solicitante_id)"
    users o|--o{ solicitudes : "atiende (tecnico_id)"
    users o|--o{ solicitudes : "registra por otro (registrada_por_id)"

    categorias ||--o{ solicitudes : "clasifica"
    ubicaciones ||--o{ solicitudes : "ubica"
    prioridades ||--o{ solicitudes : "vigente (prioridad_id)"
    prioridades o|--o{ solicitudes : "sugerida (prioridad_sugerida_id)"
    estados ||--o{ solicitudes : "estado actual"

    solicitudes ||--o{ comentarios : "tiene"
    users ||--o{ comentarios : "escribe"

    solicitudes ||--o{ adjuntos : "tiene"
    comentarios o|--o{ adjuntos : "opcional"
    users ||--o{ adjuntos : "sube"

    solicitudes ||--o{ historial_solicitudes : "registra eventos"
    users o|--o{ historial_solicitudes : "autor (nullable si sistema)"
```

---

## Reglas de integridad e índices (SRS 4.5)

- **Integridad referencial:**
  - `RESTRICT` hacia catálogos (`roles`, `ubicaciones`, `categorias`, `prioridades`, `estados`) y `users` (se desactivan, no se eliminan físicamente).
  - `CASCADE` únicamente desde `solicitudes` hacia `comentarios`, `adjuntos` e `historial_solicitudes`.
- **Índices principales:**
  - `(estado_id, prioridad_id, created_at)` en `solicitudes`
  - `(solicitante_id, estado_id)` en `solicitudes`
  - `(tecnico_id, estado_id)` en `solicitudes`
  - `fecha_limite` y `codigo` en `solicitudes`
  - `solicitud_id` en `comentarios`, `adjuntos` e `historial_solicitudes`
- **Orden de migraciones por dependencias:**
  1. `roles`
  2. `users`
  3. `ubicaciones`
  4. `categorias`
  5. `prioridades`
  6. `estados`
  7. `solicitudes`
  8. `comentarios`
  9. `adjuntos`
  10. `historial_solicitudes`
  11. `notifications` *(estándar Laravel)*
  12. `jobs` *(estándar Laravel)*
