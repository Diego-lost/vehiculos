# Sistema de Transporte (PHP + MySQL)

Aplicación web para **localhost** (XAMPP y similares): el **operador** inicia sesión y registra **solicitudes de pasajeros** (nombre, cantidad de pasajes, destino, día y hora de salida). El sistema intenta **asignar un vehículo** según cupos disponibles ese día.

---

## Qué incluye este proyecto

| Área | Descripción |
|------|-------------|
| Login | Solo para **personal operador** que registra pasajeros (no es login de pasajeros). |
| Solicitudes | Datos del pasajero responsable, **1 a 4 pasajes** por solicitud (familiares, etc.). |
| Destinos | **Sur, Norte, Este, Oeste** (internamente códigos 1–4). |
| Día y hora | **Día del viaje** y **hora de salida deseada** (entre 08:00 y 16:00). |
| Disponibilidad | Resumen de **cupos libres por destino** para la fecha que consultas; tabla de uso por vehículo. |
| Asignación | Busca un vehículo del mismo destino con cupo suficiente ese día; si no hay, aviso de lleno / sin vehículos. |
| Horario del sistema | Si el operador registra **fuera de 08:00–16:00** (hora actual del servidor), la solicitud queda **PENDIENTE**. |

---

## Estructura de archivos

```
transporte_localhost/
├── index.php              # Panel principal (requiere sesión): formulario y consultas
├── login.php              # Inicio de sesión del operador
├── logout.php             # Cierra sesión y vuelve al login
├── procesar.php           # Recibe el POST del formulario y procesa la solicitud
├── auth.php               # Funciones de sesión: login, logout, requireLogin
├── db.php                 # Conexión PDO, reglas de negocio y consultas SQL
├── config.php             # Host, puerto, nombre de BD, usuario MySQL, zona horaria
├── README.md              # Esta guía
└── sql/
    ├── schema.sql         # Crea la BD desde cero (tablas + datos de ejemplo)
    └── migration_departure_and_trip_date.sql  # Solo si ya tenías BD sin hora de salida
```

---

## Requisitos

- **PHP** 8.0 o superior (con extensiones **pdo_mysql**).
- **MySQL** o **MariaDB**.
- **Apache** (por ejemplo **XAMPP**).

---

## Instalación paso a paso

### 1. Copiar el proyecto

Coloca la carpeta `transporte_localhost` dentro del directorio web del servidor, por ejemplo:

`c:\xampp\htdocs\Ingenieria web\transporte_localhost\`

La **URL** dependerá de dónde quedó la carpeta (ver sección [Cómo abrirlo en el navegador](#cómo-abrirlo-en-el-navegador)).

### 2. Base de datos

- Nombre de la base de datos: **`transporte_app`** (definido en `config.php` y creado por `sql/schema.sql`).

**Instalación nueva (recomendado):**

1. Abre **phpMyAdmin** (con MySQL de XAMPP encendido).
2. Pestaña **SQL** y pega el contenido de **`sql/schema.sql`**, o importa el archivo.
3. Deberías ver las tablas: `users`, `vehicles`, `transport_requests`, `assignments`.

**Si ya tenías `transporte_app` creada antes (sin la columna de hora de salida):**

- Ejecuta además **`sql/migration_departure_and_trip_date.sql`** para añadir `departure_time` a `transport_requests`.

### 3. Credenciales de MySQL

Edita **`config.php`** si no usas el valor por defecto de XAMPP:

- `DB_HOST`, `DB_PORT`, `DB_NAME` (`transporte_app`)
- `DB_USER` (suele ser `root`)
- `DB_PASS` (suele vacío en XAMPP)

La zona horaria del negocio está en `TZ_NAME` (por defecto `America/Lima`).

### 4. Usuario operador de prueba

Tras importar `schema.sql`:

| Campo    | Valor        |
|----------|--------------|
| Usuario  | `operador1`  |
| Clave    | `123456`     |

> En entornos reales, cambia la clave o crea usuarios nuevos en la tabla `users` (la clave debe guardarse con **hash** `password_hash` de PHP, no en texto plano).

---

## Cómo abrirlo en el navegador

La ruta **no** es siempre la misma: depende de la carpeta padre bajo `htdocs`.

Ejemplos:

- Si el proyecto está en `htdocs\Ingenieria web\transporte_localhost\`:

  `http://localhost/Ingenieria%20web/transporte_localhost/login.php`

- Si lo copiaste directo a `htdocs\transporte_localhost\`:

  `http://localhost/transporte_localhost/login.php`

1. Entra con **login.php**.
2. Tras iniciar sesión, el sistema te lleva a **index.php** (panel del operador).

---

## Cómo usar el sistema (flujo)

1. **Iniciar sesión** como operador.
2. En **“Ver estado por fecha”** elige la **fecha** y pulsa **Consultar** (o usa el enlace con `?fecha=AAAA-MM-DD`).
3. Revisa el bloque **“Disponibilidad para [fecha]”**: cupos libres por **Sur / Norte / Este / Oeste** para ese día.
4. En **“Nueva solicitud de pasajeros”** completa:
   - **Día del viaje** (debe ser hoy o una fecha futura).
   - **Hora de salida deseada** (08:00–16:00).
   - Nombre del pasajero responsable, cantidad de pasajes (1–4), destino.
5. **Registrar y asignar**:
   - Si el registro es **dentro del horario del sistema (08:00–16:00 hora del servidor)** y hay cupo, se intenta asignar un vehículo y el mensaje lo indica.
   - Si no hay cupo en ese destino ese día, la solicitud puede quedar **PENDIENTE** con el mensaje correspondiente.
   - Si el operador registra **fuera** de ese horario de sistema, la solicitud queda **PENDIENTE** aunque haya cupos (regla de negocio actual).

---

## Reglas de negocio resumidas

- **Capacidad**: cada vehículo tiene hasta **4 pasajeros** por día (suma de pasajes de las solicitudes asignadas ese día).
- **Pasajes por solicitud**: entre **1 y 4** (un pasajero puede comprar varios para familiares en una sola solicitud).
- **Destinos**: Sur (1), Norte (2), Este (3), Oeste (4).
- **Hora de salida solicitada**: solo valores entre **08:00 y 16:00** (validación en servidor).
- **Estados** en `transport_requests` incluyen: `PENDIENTE`, `ASIGNADA`, `ASIGNACION_EN_PROCESO` (según el flujo de registro y asignación).

---

## Tablas principales (referencia rápida)

- **`users`**: operadores (usuario, nombre, hash de contraseña).
- **`vehicles`**: vehículos por destino y capacidad.
- **`transport_requests`**: cada solicitud (pasajero, pasajes, hora de salida deseada, fecha del viaje, estado, etc.).
- **`assignments`**: vínculo solicitud ↔ vehículo cuando hubo asignación.

---

## Solución de problemas

| Síntoma | Qué revisar |
|---------|-------------|
| Página en blanco o error al guardar | Que exista la columna **`departure_time`** en `transport_requests` (migración o `schema.sql` completo). |
| Error de conexión MySQL | Apache y **MySQL** encendidos en XAMPP; nombre de BD **`transporte_app`**; `config.php` correcto. |
| 404 al abrir la URL | La ruta debe coincidir con la carpeta real bajo `htdocs` (espacios en el nombre de carpeta → `%20` en la URL). |
| Login incorrecto | Usuario `operador1` / clave `123456` tras importar `schema.sql`; si cambiaste datos, revisa tabla `users`. |
| No asigna vehículo | Cupos llenos ese día para ese destino, o registro fuera del horario del sistema (queda pendiente). |

---

## Archivos que tocan la lógica principal

- **`config.php`**: credenciales y zona horaria.
- **`db.php`**: conexión, consultas, etiquetas de destino, disponibilidad por fecha, creación de solicitudes y asignación a vehículos.
- **`auth.php`**: sesión del operador.
- **`procesar.php`**: validaciones del formulario y llamadas a guardar / asignar.
- **`index.php`**: interfaz del operador.

---

## Nota de seguridad (producción)

Este proyecto está pensado para **aprendizaje / localhost**. Para un entorno real harían falta HTTPS, políticas de contraseñas, roles, auditoría y endurecimiento del servidor; no confíes en el usuario demo tal cual.
