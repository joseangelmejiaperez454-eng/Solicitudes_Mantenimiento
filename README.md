# Mantenimiento — Plataforma de Solicitudes de Mantenimiento

Aplicación web independiente para la gestión integral de solicitudes de mantenimiento, desarrollada con arquitectura **MVC** y **API REST** sobre **Laravel 12** y **MySQL 8**.

> **Estado del proyecto:** **Sprint 2 (Backend, Base de Datos, API REST y Pruebas)** completado.  
> El repositorio incluye el modelo de base de datos (14 migraciones y 7 seeders), lógica de negocio, políticas de autorización, 42 rutas API con autenticación Sanctum, documentación de la API y suite de pruebas automatizadas.

---

## 1. Descripción del proyecto

**Mantenimiento** centraliza el ciclo de vida completo de una solicitud de mantenimiento (registro, asignación, atención, resolución, cierre y confirmación) con responsables definidos, estados visibles, plazos por prioridad e historial inmutable.

### Problema que resuelve
Evita la pérdida o duplicidad de reportes realizados por llamadas o mensajes informales, brinda visibilidad del estado al solicitante, formaliza la priorización mediante plazos (SLA), conserva un historial auditable y entrega datos consolidados para la toma de decisiones.

### Roles del sistema
- **Solicitante:** Crea y consulta sus solicitudes, comenta/adjunta evidencias, confirma o reabre la solución y califica la atención.
- **Técnico:** Atiende las solicitudes asignadas, actualiza estados de atención, registra la solución y consulta su historial de trabajos.
- **Supervisor:** Visualiza todas las solicitudes con filtros, define prioridades, asigna/reasigna técnicos, cancela solicitudes inválidas/duplicadas, consulta indicadores y exporta a CSV.
- **Administrador:** Gestiona usuarios, roles y catálogos (categorías, ubicaciones jerárquicas y prioridades) y consulta la bitácora general en solo lectura.

---

## 2. Alcance y exclusiones

### Dentro del alcance
- Interfaz web responsive en español de Colombia (`es_CO`), zona horaria `America/Bogota` (fechas almacenadas en UTC).
- Código único por solicitud con formato `MNT-AAAA-NNNNN` y borrado lógico (`SoftDeletes`).
- Prioridades con plazos (SLA): **Baja (120 h)**, **Media (72 h)**, **Alta (24 h)** y **Crítica (4 h)**.
- Ciclo de estados: `Pendiente`, `Asignada`, `En proceso`, `En espera`, `Resuelta`, `Cerrada` y `Cancelada`, con cierre automático a los 3 días sin respuesta del solicitante.
- Comentarios (públicos e internos para el equipo técnico) y hasta 3 archivos adjuntos por solicitud (`jpg`, `png`, `pdf`, máximo 5 MB cada uno) almacenados en disco privado.
- Historial inmutable de eventos y bitácora general de auditoría.
- Notificaciones por correo electrónico (en cola) y en la aplicación, además de alertas de vencimiento (< 20 % del plazo y vencidas) mediante el *scheduler* de Laravel cada 15 minutos.
- Panel de indicadores y exportación de listados filtrados a CSV (`UTF-8` con BOM).

### Fuera de alcance (v1.0)
- Gestión de inventario y repuestos.
- Mantenimiento preventivo programado.
- Aplicación móvil nativa.
- Integraciones con sistemas externos (únicamente servidor SMTP para correo).
- Gestión de costos y facturación.

---

## 3. Requisitos del entorno

- **PHP:** `>= 8.2`
- **Framework:** Laravel `12.x` (con Laravel Sanctum `4.x`)
- **Base de datos:** MySQL `8.0`
- **Gestor de dependencias:** Composer `2.x`
- **Contenedores (recomendado):** Docker y Docker Compose (p. ej. Laravel Sail) o entorno local equivalente (LAMP / XAMPP).
- **Correo (desarrollo/producción):** Servidor SMTP (p. ej. Mailpit en entorno local con Docker).
- **Control de versiones:** Git.

---

## 4. Instalación y ejecución

### Entorno local (PHP 8.2+ y MySQL 8 — LAMP / XAMPP / nativo)
1. Clonar el repositorio e instalar dependencias:
   ```bash
   git clone https://github.com/joseangelmejiaperez454-eng/Solicitudes_Mantenimiento.git
   cd Solicitudes_Mantenimiento
   composer install
   ```
2. Copiar `.env.example` a `.env` y configurar las credenciales locales de MySQL 8 (`DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_DATABASE=mantenimiento`, `APP_TIMEZONE=America/Bogota`).
3. Generar la clave de aplicación, ejecutar migraciones/seeders y levantar el servidor:
   ```bash
   php artisan key:generate
   php artisan migrate --seed
   php artisan serve
   ```
4. *(Opcional)* Ejecutar cola de correos, tareas programadas y suite de pruebas:
   ```bash
   php artisan queue:work
   php artisan schedule:work
   php artisan test
   ```

### Usuarios de prueba (Seeders)
El seeder `UserSeeder` crea cuatro usuarios iniciales (contraseña: `Password123!`):
- **Administrador:** `admin@mantenimiento.local`
- **Supervisor:** `supervisor@mantenimiento.local`
- **Técnico:** `tecnico@mantenimiento.local`
- **Solicitante:** `solicitante@mantenimiento.local`

*(Opcional: el proyecto también es compatible con entornos en contenedores como Docker/Laravel Sail si algún integrante del equipo lo prefiere).*

---

## 5. Estructura del repositorio

```text
Solicitudes_Mantenimiento/
├── app/
│   ├── Exceptions/                # ReglaNegocioException
│   ├── Http/
│   │   ├── Controllers/Api/       # Auth, Solicitudes, Comentarios, Adjuntos, Catálogos, Reportes, Admin
│   │   ├── Middleware/            # EnsureUserIsActive
│   │   ├── Requests/              # FormRequests de validación
│   │   └── Resources/             # API Resources
│   ├── Models/                    # 10 modelos Eloquent (Solicitud, User, Role, Estado, etc.)
│   ├── Notifications/             # Notificaciones en cola y BD
│   ├── Policies/                  # Autorización por rol (Solicitud, User, Catalogo, Historial)
│   └── Services/                  # Lógica de negocio (SolicitudService, UsuarioService)
├── database/
│   ├── factories/                 # Factories para pruebas
│   ├── migrations/                # 14 migraciones (10 tablas de dominio + soporte Laravel/Sanctum)
│   └── seeders/                   # 7 seeders (roles, estados, prioridades, categorías, ubicaciones, usuarios)
├── docs/
│   ├── SRS/                       # SRS_Plataforma_de_Solicitudes_de_Mantenimiento.docx
│   ├── api/                       # API_DOCUMENTATION.md (referencia de endpoints REST)
│   ├── erd/                       # modelo_entidad_relacion.md (diagrama ER de 10 tablas)
│   └── prototipos/                # Capturas de pantalla_Prototipo.zip
├── routes/
│   └── api.php                    # 42 rutas API protegidas con Sanctum
├── tests/
│   ├── Feature/                   # AuthTest, AutorizacionTest, FlujoEstadosTest, PaginacionYFiltrosTest, ReportesTest
│   └── Unit/                      # TransicionEstadoUnitTest
├── .gitignore
└── README.md
```

---

## 6. Convenciones de Git y flujo de trabajo

El proyecto utiliza revisión por **Pull Request (PR)** sobre la rama principal `main` (protegida).

### Ramas
- `main`: rama estable; solo recibe cambios mediante PR aprobado.
- `docs/<tema>`: documentación, SRS, diagramas y prototipos (ej. `docs/sprint-1-analisis-diseno`).
- `feat/<modulo>`: nuevas funcionalidades o historias de usuario (ej. `feat/hu-03-crear-solicitud`).
- `fix/<descripcion>`: corrección de errores.
- `chore/<tarea>`: configuración, dependencias o mantenimiento técnico.

### Commits (Conventional Commits)
Formato: `<tipo>(<alcance>): <descripción breve en imperativo>`
- `docs(sprint1): agregar SRS v1.0 y README inicial`
- `chore(repo): inicializar proyecto Laravel 11 y .gitignore`
- `feat(solicitudes): implementar creación con código MNT-AAAA-NNNNN`
- `test(auth): agregar pruebas de autorización por rol`

---

## 7. Estado actual del avance (Sprint 2 — Backend, BD, API REST y Pruebas)

| Entregable / Actividad | Estado | Observaciones |
| :--- | :--- | :--- |
| Análisis, SRS v1.0, 29 HU y Modelo ER (10 tablas) | Completado | Documentado en `docs/SRS/` y `docs/erd/modelo_entidad_relacion.md`. |
| Prototipos de interfaces (pantallas P01–P20) | Completado | Disponible en `docs/prototipos/Capturas de pantalla_Prototipo.zip`. |
| Base de datos (14 migraciones y 7 seeders) | Completado | Tablas de dominio, catálogos, roles y usuarios iniciales en MySQL 8. |
| Modelos, Servicios, Policies y Reglas de Negocio | Completado | Implementado en `app/Models/`, `app/Services/` y `app/Policies/`. |
| API REST con Sanctum (42 endpoints) y documentación | Completado | Rutas en `routes/api.php` y guía en `docs/api/API_DOCUMENTATION.md`. |
| Suite de pruebas automatizadas (Unit y Feature) | Completado | Pruebas de autenticación, autorización, flujo de estados, filtros y reportes en `tests/`. |

---

## 8. Hoja de ruta del MVP (13 requisitos obligatorios)

El Producto Mínimo Viable (MVP) requiere implementar los **13 requisitos funcionales de prioridad `M` (Debe)** definidos en el SRS v1.0:

1. **RF-01 (Acceso):** Registrarse, iniciar y cerrar sesión y recuperar contraseña por correo (`HU-01`).
2. **RF-02 (Acceso):** Permitir al Administrador crear, editar, activar/desactivar usuarios y asignarles rol (`HU-02`).
3. **RF-03 (Solicitudes):** Crear solicitud con título, descripción, categoría, ubicación, prioridad sugerida y hasta 3 adjuntos (`jpg`, `png`, `pdf`, máx. 5 MB c/u) (`HU-03`).
4. **RF-04 (Solicitudes):** Asignar código único `MNT-AAAA-NNNNN` y estado inicial `Pendiente` (`HU-03`).
5. **RF-05 (Solicitudes):** Mostrar al Solicitante sus solicitudes con filtros, búsqueda y detalle con historial (`HU-04`, `HU-05`).
6. **RF-07 (Gestión):** Mostrar al Supervisor todas las solicitudes con filtros combinados, búsqueda y marca de vencidas (`HU-08`).
7. **RF-08 (Gestión):** Permitir al Supervisor asignar y reasignar un técnico activo mostrando su carga abierta y motivo al reasignar (`HU-09`).
8. **RF-09 (Gestión):** Permitir al Supervisor definir o ajustar la prioridad y calcular la fecha límite (`HU-10`).
9. **RF-10 (Atención):** Mostrar al Técnico solo sus solicitudes asignadas, ordenadas por prioridad y fecha límite (`HU-11`).
10. **RF-11 (Atención):** Permitir cambiar el estado respetando las transiciones válidas (`HU-12`).
11. **RF-13 (Seguimiento):** Guardar un historial inmutable de eventos con usuario, fecha y nota (`HU-05`, `HU-09`, `HU-12`).
12. **RF-14 (Atención):** Exigir descripción de la solución (mínimo 20 caracteres) al marcar como `Resuelta` (`HU-13`).
13. **RF-17 (Administración):** Permitir al Administrador gestionar categorías, ubicaciones y prioridades; lo ya usado solo se desactiva (`HU-07`).

### Criterios de aceptación del MVP (SRS Sección 5)
- Los **13 requisitos obligatorios (`M`)** implementados y verificados según los criterios de aceptación de sus historias de usuario.
- **Suite de pruebas automatizadas** aprobada, incluyendo flujo de estados (con transiciones rechazadas) y autorización por rol (`Policies`/`Gates`).
- **Flujo integral por roles** ejecutado de extremo a extremo sin errores (crear → asignar → atender → resolver → confirmar).
- **Rendimiento:** listados respondiendo en menos de **2 segundos** con **100 usuarios concurrentes** y **50.000 solicitudes** de prueba.
- **Respaldo:** prueba de **restauración de copia de seguridad** (base de datos y adjuntos) ejecutada y documentada.
- Requisitos `S` y `C` no incluidos en el MVP registrados en el backlog con su prioridad.
