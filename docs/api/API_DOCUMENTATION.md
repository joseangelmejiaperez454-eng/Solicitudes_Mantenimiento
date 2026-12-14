# Documentación de la API REST — Plataforma de Solicitudes de Mantenimiento

Base URL: `/api`  
Autenticación: **Laravel Sanctum** (`Authorization: Bearer <token>` o sesión SPA con CSRF).  
Zona horaria de respuesta: `America/Bogota` (ISO-8601).  
Formato de errores de validación: HTTP `422` con mensajes en español.

---

## 1. Autenticación y Perfil

### 1.1 Registrar solicitante
- **Método y ruta:** `POST /api/auth/register`
- **Acceso:** Público (asigna rol `Solicitante` automáticamente).
- **Body (JSON):**
  - `name` (string, requerido, máx. 255)
  - `email` (string, requerido, email único)
  - `password` (string, requerido, mín. 8 caracteres)
  - `password_confirmation` (string, requerido, igual a `password`)
  - `telefono` (string, opcional, máx. 30)
- **Códigos:** `201 Created`, `422 Unprocessable Entity`
- **Ejemplo de petición:**
```json
{
  "name": "Ana Pérez",
  "email": "ana@ejemplo.com",
  "password": "Password123!",
  "password_confirmation": "Password123!",
  "telefono": "3001112233"
}
```
- **Ejemplo de respuesta (`201`):**
```json
{
  "message": "Registro exitoso.",
  "user": {
    "id": 5,
    "name": "Ana Pérez",
    "email": "ana@ejemplo.com",
    "telefono": "3001112233",
    "activo": true,
    "email_verificado": false,
    "rol": { "id": 1, "nombre": "Solicitante" },
    "created_at": "2026-12-07T15:30:00-05:00"
  },
  "token": "1|abc123..."
}
```

### 1.2 Iniciar sesión
- **Método y ruta:** `POST /api/auth/login`
- **Acceso:** Público (límite: 5 intentos por minuto por correo e IP).
- **Body (JSON):** `email` (requerido), `password` (requerido).
- **Códigos:** `200 OK`, `401 Unauthorized`, `403 Forbidden` (usuario desactivado), `422`, `429 Too Many Requests`.
- **Ejemplo de respuesta (`200`):**
```json
{
  "message": "Inicio de sesión exitoso.",
  "user": {
    "id": 1,
    "name": "Administrador Sistema",
    "email": "admin@mantenimiento.local",
    "activo": true,
    "rol": { "id": 4, "nombre": "Administrador" }
  },
  "token": "2|xyz789..."
}
```

### 1.3 Recuperar y restablecer contraseña
- **Solicitar enlace:** `POST /api/auth/forgot-password` (Público; Body: `email`). Códigos: `200 OK`, `422`.
- **Restablecer contraseña:** `POST /api/auth/reset-password` (Público; Body: `token`, `email`, `password` mín. 8, `password_confirmation`). Códigos: `200 OK`, `422`.

### 1.3b Verificación de correo electrónico
- **Verificar enlace:** `GET /api/auth/email/verify/{id}/{hash}` (Ruta firmada; códigos: `200 OK`, `403 Forbidden`).
- **Reenviar verificación:** `POST /api/auth/email/verification-notification` (Autenticado; límite: 1 por minuto; códigos: `200 OK`, `429 Too Many Requests`).

### 1.4 Cerrar sesión
- **Método y ruta:** `POST /api/auth/logout`
- **Acceso:** Autenticado.
- **Códigos:** `200 OK`, `401`.

### 1.5 Usuario autenticado
- **Método y ruta:** `GET /api/auth/me`
- **Acceso:** Autenticado y activo.
- **Códigos:** `200 OK`, `401`, `403`.

### 1.6 Actualizar perfil
- **Método y ruta:** `PUT /api/auth/profile`
- **Acceso:** Autenticado y activo (no permite cambiar correo ni rol).
- **Body (JSON):** `name` (requerido), `telefono` (opcional).
- **Códigos:** `200 OK`, `422`.

### 1.7 Cambiar contraseña
- **Método y ruta:** `PUT /api/auth/password`
- **Acceso:** Autenticado y activo (cierra las demás sesiones/tokens activos).
- **Body (JSON):** `current_password` (requerido), `password` (mín. 8), `password_confirmation`.
- **Códigos:** `200 OK`, `422`.

---

## 2. Catálogos

### 2.1 Consultar catálogos
- **Método y ruta:** `GET /api/catalogos`
- **Acceso:** Autenticado y activo.
- **Query params:** `incluir_inactivos` (boolean, opcional).
- **Códigos:** `200 OK`.
- **Respuesta (`200`):** Retorna `categorias`, `ubicaciones`, `prioridades`, `estados` y `roles`.

---

## 3. Solicitudes de Mantenimiento

### 3.1 Listar solicitudes
- **Método y ruta:** `GET /api/solicitudes`
- **Acceso:**
  - `Solicitante`: solo sus propias solicitudes (más recientes primero).
  - `Técnico`: solo asignadas a él (por defecto no finalizadas ordenadas por prioridad y `fecha_limite`; con `historial_tecnico=1` muestra `Resuelta`/`Cerrada`).
  - `Supervisor` / `Administrador`: todas las solicitudes (`Pendientes` primero, luego prioridad y antigüedad).
- **Query params:** `page`, `per_page` (1..25, defecto 15), `estado` (slug), `prioridad_id`, `categoria_id`, `ubicacion_id`, `tecnico_id`, `fecha_desde` (`YYYY-MM-DD`), `fecha_hasta` (`YYYY-MM-DD`), `vencidas` (`1`/`0`), `buscar` (código o título), `historial_tecnico` (`1`/`0`).
- **Códigos:** `200 OK`, `401`, `403`.

### 3.2 Consultar posibles duplicados
- **Método y ruta:** `GET /api/solicitudes/duplicados`
- **Acceso:** Autenticado y activo.
- **Query params:** `categoria_id` (requerido), `ubicacion_id` (requerido).
- **Códigos:** `200 OK`, `422`.
- **Respuesta (`200`):** Hasta 3 solicitudes no finalizadas con `id`, `codigo`, `titulo`, `estado`.

### 3.3 Crear solicitud
- **Método y ruta:** `POST /api/solicitudes`
- **Acceso:** `Solicitante`, `Supervisor`.
- **Body (`multipart/form-data` o JSON):**
  - `titulo` (string, requerido, máx. 120)
  - `descripcion` (string, requerido, mín. 20)
  - `categoria_id` (integer, requerido, activa)
  - `ubicacion_id` (integer, requerido, activa)
  - `prioridad_sugerida_id` (integer, opcional, defecto `Media`)
  - `prioridad_id` (integer, opcional, solo `Supervisor`)
  - `solicitante_id` (integer, opcional, solo `Supervisor` para registrar en nombre de otro)
  - `adjuntos[]` (archivos, máx. 3, `jpg`/`png`/`pdf`, máx. 5 MB c/u)
- **Códigos:** `201 Created`, `403`, `422`.
- **Ejemplo de respuesta (`201`):**
```json
{
  "message": "Solicitud creada correctamente.",
  "data": {
    "id": 1,
    "codigo": "MNT-2026-00001",
    "titulo": "Fuga de agua en baño piso 1",
    "vencida": false,
    "fecha_limite": "2026-12-10T15:30:00-05:00",
    "estado": { "id": 1, "nombre": "Pendiente", "slug": "pendiente", "es_final": false }
  }
}
```

### 3.4 Ver detalle de solicitud
- **Método y ruta:** `GET /api/solicitudes/{solicitud}`
- **Acceso:** `Solicitante` (solo propia; oculta comentarios internos), `Técnico` (solo asignada), `Supervisor`, `Administrador`.
- **Códigos:** `200 OK`, `403 Forbidden`, `404 Not Found`.

### 3.5 Editar solicitud pendiente
- **Método y ruta:** `PUT /api/solicitudes/{solicitud}`
- **Acceso:** `Solicitante` dueño únicamente mientras el estado sea `Pendiente`.
- **Body:** `titulo`, `descripcion`, `categoria_id`, `ubicacion_id`, `prioridad_sugerida_id`, `adjuntos[]`.
- **Códigos:** `200 OK`, `403`, `422`.

### 3.6 Asignar o reasignar técnico
- **Método y ruta:** `PATCH /api/solicitudes/{solicitud}/asignar`
- **Acceso:** `Supervisor`.
- **Body (JSON):** `tecnico_id` (requerido, activo con rol `Técnico`), `motivo` (obligatorio si es reasignación).
- **Códigos:** `200 OK`, `403`, `422`.

### 3.7 Cambiar prioridad (recalcula fecha límite)
- **Método y ruta:** `PATCH /api/solicitudes/{solicitud}/prioridad`
- **Acceso:** `Supervisor`.
- **Body (JSON):** `prioridad_id` (requerido, activa), `motivo` (opcional).
- **Códigos:** `200 OK`, `403`, `422`.

### 3.8 Cambiar estado (máquina de estados SRS 4.2)
- **Método y ruta:** `PATCH /api/solicitudes/{solicitud}/estado`
- **Acceso:** Según transición (ver tabla SRS 4.2):
  - `pendiente` → `asignada` (Supervisor)
  - `pendiente` → `cancelada` (Solicitante dueño o Supervisor, con `motivo`)
  - `asignada` | `en_proceso` | `en_espera` → `cancelada` (Supervisor, `motivo` mín. 10 chars, `codigo_duplicada` opcional)
  - `asignada` → `en_proceso` (Técnico asignado)
  - `asignada` → `pendiente` (Técnico asignado o Supervisor, `motivo` obligatorio)
  - `en_proceso` → `en_espera` (Técnico asignado o Supervisor, `motivo` obligatorio)
  - `en_espera` → `en_proceso` (Técnico asignado o Supervisor)
  - `en_proceso` → `resuelta` (Técnico asignado, `solucion` mín. 20 chars)
  - `resuelta` → `cerrada` (Solicitante dueño)
  - `resuelta` → `en_proceso` (Solicitante dueño, `motivo` obligatorio)
- **Body (JSON):**
```json
{
  "estado": "resuelta",
  "solucion": "Se reemplazó el empaque defectuoso y se verificó la presión."
}
```
- **Códigos:** `200 OK`, `403 Forbidden`, `422 Unprocessable Entity` (transición inválida o falta motivo/solución).

### 3.9 Calificar atención
- **Método y ruta:** `POST /api/solicitudes/{solicitud}/calificar`
- **Acceso:** `Solicitante` dueño (una sola vez, solo si fue cerrada por confirmación).
- **Body (JSON):** `calificacion` (entero `1..5`), `comentario_calificacion` (opcional, máx. 300).
- **Códigos:** `200 OK`, `403`, `422`.

### 3.10 Listar técnicos disponibles con carga abierta
- **Método y ruta:** `GET /api/tecnicos-disponibles`
- **Acceso:** `Supervisor`, `Administrador`.
- **Códigos:** `200 OK`, `403`.

---

## 4. Comentarios, Adjuntos y Notificaciones

### 4.1 Publicar comentario (inmutable)
- **Método y ruta:** `POST /api/solicitudes/{solicitud}/comentarios`
- **Acceso:** `Solicitante` dueño, `Técnico` asignado o `Supervisor` (solo en solicitudes no finalizadas).
- **Body:** `contenido` (requerido), `es_interno` (boolean, solo `Técnico`/`Supervisor`), `adjuntos[]` (máx. 3).
- **Códigos:** `201 Created`, `403`, `422`.

### 4.2 Descargar adjunto privado
- **Método y ruta:** `GET /api/adjuntos/{adjunto}/descargar`
- **Acceso:** Mismos permisos que `GET /api/solicitudes/{solicitud}`.
- **Códigos:** `200 OK` (stream de archivo), `403 Forbidden`, `404 Not Found`.

### 4.3 Notificaciones en la aplicación
- `GET /api/notificaciones` — Lista paginada y `unread_count`.
- `PATCH /api/notificaciones/{id}/leer` — Marca una notificación como leída.
- `PATCH /api/notificaciones/leer-todas` — Marca todas como leídas.

---

## 5. Administración (solo rol `Administrador`)

### 5.1 Gestión de usuarios
- `GET /api/admin/usuarios` — Lista paginada con filtros `role_id`, `activo`, `buscar`.
- `POST /api/admin/usuarios` — Crea usuario activo y verificado (`role_id`, `name`, `email`, `password`, `telefono`).
- `GET /api/admin/usuarios/{usuario}` — Detalle de usuario.
- `PUT /api/admin/usuarios/{usuario}` — Actualiza usuario/rol/estado (valida RN-09 y RN-10).
- **Códigos:** `200`/`201`, `403 Forbidden`, `422`.

### 5.2 Gestión de catálogos
- `POST /api/admin/categorias`, `PUT /api/admin/categorias/{categoria}`, `DELETE /api/admin/categorias/{categoria}`
- `POST /api/admin/ubicaciones`, `PUT /api/admin/ubicaciones/{ubicacion}`, `DELETE /api/admin/ubicaciones/{ubicacion}`
- `POST /api/admin/prioridades`, `PUT /api/admin/prioridades/{prioridad}`, `DELETE /api/admin/prioridades/{prioridad}`
- **Regla de negocio:** Si el registro está en uso, `DELETE` retorna `422` indicando que debe desactivarse (`activa: false`).

### 5.3 Bitácora general (solo lectura)
- **Método y ruta:** `GET /api/admin/bitacora`
- **Acceso:** `Administrador`.
- **Query params:** `user_id`, `evento`, `solicitud_id`, `fecha_desde`, `fecha_hasta`, `page` (25 registros por página).
- **Códigos:** `200 OK`, `403 Forbidden`.

---

## 6. Reportes e Indicadores (`Supervisor`, `Administrador`)

### 6.1 Panel de indicadores
- **Método y ruta:** `GET /api/reportes/indicadores`
- **Acceso:** `Supervisor`, `Administrador`.
- **Query params:** `periodo` (`7d`, `30d`, `mes_actual`, `personalizado`), `fecha_desde`, `fecha_hasta`.
- **Códigos:** `200 OK`, `403 Forbidden`.
- **Respuesta (`200`):** Retorna `periodo`, `totales_por_estado`, `vencidas`, `por_categoria`, `carga_por_tecnico` (con `calificacion_promedio`) y `tiempo_promedio_resolucion_horas`.

### 6.2 Exportar solicitudes a CSV
- **Método y ruta:** `GET /api/reportes/exportar-csv`
- **Acceso:** `Supervisor`, `Administrador`.
- **Query params:** Mismos filtros que `GET /api/solicitudes` (`estado`, `prioridad_id`, `categoria_id`, `ubicacion_id`, `tecnico_id`, `fecha_desde`, `fecha_hasta`, `vencidas`, `buscar`).
- **Códigos:** `200 OK` (descarga `text/csv; charset=UTF-8` con BOM UTF-8 y fechas `AAAA-MM-DD HH:MM`), `403 Forbidden`.
