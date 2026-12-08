# Control · Inventario de Comercial Los Andes

Control es un proyecto universitario para llevar el inventario de Comercial Los Andes en La Ceja, El Alto. Permite saber cuánto hay de cada producto en Mostrador y Depósito, y revisar cómo cambió el stock después de una compra, venta o transferencia.

## Qué incluye

- **Catálogos** de productos, categorías, almacenes, proveedores y clientes.
- **Compras y ventas** con comprobantes, devoluciones y anulaciones. También hay órdenes de compra que se pueden recibir por partes.
- **Inventario** con stock por almacén, transferencias, conteos físicos y Kárdex. El Kárdex muestra las entradas, salidas y el saldo de cada producto.
- **Caja** para abrir y cerrar turnos y revisar el efectivo esperado.
- **Reportes** de stock, Kárdex, compras y ventas, con opciones de PDF, Excel e impresión.
- **Reposición** con alertas de stock bajo y sugerencias de compra o traslado según el historial de ventas.
- **Usuarios y auditoría** con permisos según el rol y el almacén asignado. La bitácora permite consultar quién hizo una operación y cuándo.

## Cómo instalarlo en Windows

Necesitas **Docker Desktop**, **PowerShell** y una copia del proyecto. Docker prepara PHP, las dependencias y las bases de datos.

1. Abre Docker Desktop y espera a que esté listo.
2. Abre PowerShell en la carpeta del proyecto, donde está `iniciar.ps1`.
3. Ejecuta este comando.

   ```powershell
   powershell -NoProfile -ExecutionPolicy Bypass -File .\iniciar.ps1
   ```

4. Cuando termine el arranque, abre [Control en localhost:8088](http://localhost:8088).

El primer arranque crea el archivo `.env`, prepara las bases de datos y carga datos de ejemplo. Puede tardar unos minutos mientras descarga las imágenes de Docker. Si el puerto 8088 está ocupado, cambia `CONTROL_PORT` y `APP_URL` en `.env` y vuelve a ejecutar el script.

## Cuentas de demostración

Puedes empezar con `admin@gmail.com`. La contraseña inicial de las cuentas de la demo es **`ControlDemo2026!`**. Estas cuentas son para practicar en la instalación local con datos ficticios.

| Cuenta | Qué puedes probar |
| --- | --- |
| `admin@gmail.com` | Administrar usuarios, ajustes y módulos del sistema. |
| `gerencia@gmail.com` | Gestionar catálogos y supervisar operaciones. |
| `ventas@gmail.com` | Registrar ventas, usar caja y consultar clientes. |
| `compras@gmail.com` | Registrar compras, emitir órdenes y consultar proveedores. |
| `almacen@gmail.com` | Recibir mercadería, transferir productos y hacer conteos físicos. |
| `auditor@gmail.com` | Consultar operaciones y revisar la bitácora. |

El administrador puede crear usuarios y asignarles un rol. El rol de despacho, por ejemplo, permite trabajar con transferencias y conteos.

## Cómo usarlo

Puedes probar un movimiento de principio a fin con la cuenta de administrador.

1. En **Stock Actual**, busca un producto y anota cuántas unidades tiene en Mostrador.
2. En **Compras**, registra una entrada de ese producto para Mostrador con un proveedor de ejemplo.
3. Vuelve a **Stock Actual** y comprueba que el saldo aumentó. Abre el **Kárdex** para ver la entrada que registraste.
4. En **Ventas**, registra una salida del mismo producto. Revisa el comprobante y verifica que el saldo bajó.
5. En **Auditoría**, consulta el registro de la operación para ver quién la hizo.

## Comandos útiles

Ejecuta los comandos desde la carpeta del proyecto.

| Para | Comando |
| --- | --- |
| Ver el estado de los servicios | `docker compose ps -a` |
| Revisar errores del arranque | `docker compose logs --tail 50 app inicializar` |
| Ejecutar las pruebas automáticas | `docker compose run --rm pruebas` |
| Detener el sistema y conservar los datos | `docker compose --profile experimental down` |

Para levantarlo otra vez, ejecuta `iniciar.ps1`.

## Cómo está organizado el proyecto

- `app/` y `routes/` contienen la lógica del sistema y las rutas.
- `resources/` contiene las pantallas, los estilos y los scripts de la interfaz.
- `database/` contiene las migraciones que crean las tablas y los datos de ejemplo.
- `tests/` contiene las pruebas automáticas.
- `modelos/` contiene los modelos experimentales de pronóstico. La demostración funciona con el pronóstico básico.

El sistema usa **Laravel, PHP, Livewire y MySQL**. Para ver qué cambió entre versiones, consulta el [historial del proyecto](CHANGELOG.md).
