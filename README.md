# Control - Sistema Web Inteligente de Inventarios

**Control** es una solución profesional para la gestión de inventarios de la tienda Comercial Los Andes. El sistema automatiza el kárdex de productos y utiliza **Inteligencia Artificial** para proyectar la demanda futura.

## Requisitos Previos

Antes de instalar, asegúrate de tener:
- **PHP 8.2** o superior.
- **Composer** instalado.
- **Node.js y NPM** instalados.
- Un gestor de base de datos: **PostgreSQL** (Recomendado), **MySQL/MariaDB** (Ej. XAMPP) o simplemente soporte para **SQLite**.

---

## Pasos para la Instalación

Sigue estos pasos detallados para configurar el sistema en una nueva PC:

### 1. Preparar la Carpeta
Descarga el proyecto desde GitHub o clónalo:
```bash
git clone https://github.com/Dylan457515/Proyecto-inventario-9-Quispe-Dylan.git
cd Proyecto-inventario-9-Quispe-Dylan
```

### 2. Instalar el Corazón del Sistema (PHP)
Ejecuta el siguiente comando para instalar todas las librerías necesarias:
```bash
composer install
```

### 3. Instalar el Diseño (Frontend)
Instala las dependencias visuales y compila los archivos:
```bash
npm install
npm run build
```

### 4. Configurar el Entorno y la Base de Datos
El proyecto está optimizado nativamente para **PostgreSQL**, pero gracias a Eloquent ORM, es 100% compatible con **MySQL** y **SQLite**.

Copia el archivo de configuración base:
```bash
cp .env.example .env
```

Abre el archivo `.env` en tu editor de código y configura la sección de base de datos según tu preferencia:

#### Opción A: PostgreSQL (Recomendado)
```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=inventario
DB_USERNAME=postgres
DB_PASSWORD=tu_contraseña
```

#### Opción B: MySQL (Si usas XAMPP/Laragon)
Crea una base de datos llamada `inventario` en phpMyAdmin y configura:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=inventario
DB_USERNAME=root
DB_PASSWORD=
```

#### Opción C: SQLite (La más rápida, sin instalar servidores)
Simplemente cambia el tipo de conexión y comenta o elimina el resto de las variables DB_. Laravel creará el archivo automáticamente.
```env
DB_CONNECTION=sqlite
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=inventario
# DB_USERNAME=root
# DB_PASSWORD=
```

### 5. Configuración Final y Datos de Prueba
Ejecuta estos tres comandos en orden:
```bash
php artisan key:generate
php artisan migrate:fresh --seed
php artisan db:seed --class=MovimientosHistoricosSeeder
```
*Esto creará las tablas, el usuario administrador y 12 meses de historia para que la IA funcione desde el primer momento.*

---

## Acceso al Sistema

Una vez instalado, inicia el servidor:
```bash
php artisan serve
```

Entra a: `http://localhost:8000/admin`

**Credenciales de acceso:**
- **Usuario:** `admin@gmail.com`
- **Contraseña:** `admin`

---

## Funciones Principales

- **Dashboard IA:** Gráficas de proyección de ventas para los próximos 3 meses.
- **Stock Actual:** Consulta en tiempo real cuánto hay de cada producto por sucursal.
- **Entradas y Salidas:** Registro de compras y ventas con validación automática de existencias.
- **Bolivia Ready:** Todo el sistema maneja montos en **Bs.**

---
**Desarrollado por:** Dylan Quispe Huallpa  
**Institución:** Universidad Salesiana de Bolivia (USB)
