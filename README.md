# Mantenimiento — Plataforma de Solicitudes de Mantenimiento

Aplicación web independiente para la gestión integral de solicitudes de mantenimiento, desarrollada con arquitectura **MVC** sobre **Laravel 11** y **MySQL 8**.

> **Estado del proyecto:** **Sprint 1 (Semana 1 — Análisis y diseño)** en curso.  
> Este repositorio contiene actualmente la línea base documental y la estructura inicial del proyecto. La implementación funcional (migraciones, modelos, controladores, vistas y pruebas) corresponde a sprints posteriores.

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
- **Framework:** Laravel `11.x`
- **Base de datos:** MySQL `8.0`
- **Gestor de dependencias:** Composer `2.x`
- **Contenedores (recomendado):** Docker y Docker Compose (p. ej. Laravel Sail) o entorno local equivalente (LAMP / XAMPP).
- **Correo (desarrollo/producción):** Servidor SMTP (p. ej. Mailpit en entorno local con Docker).
- **Control de versiones:** Git.

---

## 4. Instalación y ejecución

> **Nota para Sprint 1:** Mientras no se implementen las migraciones ni la lógica de negocio (Sprint 2+), estos pasos sirven como guía estándar para levantar el entorno local.

### Entorno local (PHP 8.2+ y MySQL 8 — LAMP / XAMPP / nativo)
1. Clonar el repositorio e instalar dependencias:
   ```bash
   git clone <URL_DEL_REPOSITORIO>
   cd solicitudes-mantenimiento
   composer install
   ```
2. Copiar `.env.example` a `.env` y configurar las credenciales locales de MySQL 8 (`DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_DATABASE=mantenimiento`, `APP_TIMEZONE=America/Bogota`).
3. Generar la clave de aplicación y levantar el servidor de desarrollo:
   ```bash
   php artisan key:generate
   php artisan serve
   ```
4. *(A partir de Sprint 2)* Ejecutar migraciones, seeders, cola y tareas programadas:
   ```bash
   php artisan migrate --seed
   php artisan queue:work
   php artisan schedule:work
   ```

*(Opcional: el proyecto también es compatible con entornos en contenedores como Docker/Laravel Sail si algún integrante del equipo lo prefiere).*

---

## 5. Estructura de carpetas (MVC en Laravel 11)

En el **Sprint 1** se deja la documentación de análisis/diseño y el esqueleto MVC mínimo; la lógica de negocio y la base de datos se implementan desde el Sprint 2.

```text
solicitudes-mantenimiento/
├── docs/                          # [Sprint 1] Análisis y diseño
│   ├── SRS_Plataforma_de_Solicitudes_de_Mantenimiento.docx
│   ├── erd/
│   │   └── modelo_entidad_relacion.md  # [Sprint 1] Diagrama ER (10 tablas)
│   └── prototipos/                # [Sprint 1 - Pendiente] Prototipos P01–P20
├── app/
│   ├── Http/Controllers/          # [Sprint 2+] Controladores (C)
│   └── Models/                    # [Sprint 2+] Modelos Eloquent (M)
├── resources/views/               # [Sprint 2+] Vistas Blade en español es_CO (V)
├── routes/                        # [Sprint 2+] Rutas web y tareas programadas
├── database/
│   ├── migrations/                # [Sprint 2+] Tablas en orden de dependencias
│   └── seeders/                   # [Sprint 2+] Datos iniciales
├── .gitignore                     # [Sprint 1] Exclusiones de Laravel y entorno local
└── README.md                      # [Sprint 1] Documentación principal del repositorio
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

## 7. Estado actual del avance (Sprint 1 — Análisis y diseño)

| Entregable / Actividad | Estado | Observaciones |
| :--- | :--- | :--- |
| Identificación del problema y usuarios | Completado | Definido en SRS v1.0 (Secciones 1.2 y 2.3). |
| Requisitos funcionales (30 RF), no funcionales (18 RNF) y reglas de negocio (10 RN) | Completado | Documentado en SRS v1.0 (Sección 4). |
| Historias de usuario (29 HU) y backlog priorizado (MoSCoW) | Completado | Documentado en SRS v1.0 (Sección 3). |
| Diseño del Modelo Entidad-Relación (diagrama de 10 tablas) | Completado | Documentado en `docs/erd/modelo_entidad_relacion.md`. |
| Prototipos de interfaces (pantallas P01–P20) | **Pendiente** | Inventario de pantallas definido en SRS 4.1; falta prototipo en `docs/prototipos/`. |
| Estructura inicial del repositorio y `README.md` | En progreso | Configurado en este sprint sin lógica de aplicación. |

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
