# Control · Comercial Los Andes

Sistema web de inventarios para **La Ceja, El Alto**. Incluye catálogos, compras, ventas, transferencias internas, Kárdex a costo promedio ponderado, alertas de stock, pronóstico trimestral y una bitácora de auditoría en otra instancia MySQL.

## Inicio en Windows

Con Docker Desktop abierto, ejecuta desde esta carpeta:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\iniciar.ps1
```

Abre [Control en el puerto 8088](http://localhost:8088). Las credenciales de la demostración están en la tabla. Todas las cuentas iniciales usan la contraseña **`ControlDemo2026!`**, configurable antes del primer arranque en `DEMO_PASSWORD`.

| Cuenta | Uso |
| --- | --- |
| `admin@gmail.com` | Superadministración de la demostración local |
| `gerencia@gmail.com` | Gestión y supervisión |
| `ventas@gmail.com` | Registro de ventas en Mostrador |
| `compras@gmail.com` | Registro de compras |
| `almacen@gmail.com` | Recepción y transferencias entre almacenes de La Ceja |
| `auditor@gmail.com` | Consulta de la bitácora |

En la demostración estas direcciones son identificadores para entrar en localhost con una contraseña de Control. Las cuentas migradas con `control:correos-demo` reciben contraseñas nuevas. Para usar Google, asigna el Gmail real de cada operador desde **Usuarios**.

El script crea `.env` una vez con claves aleatorias y secretos distintos para cada base. Si el puerto ya está ocupado, ajusta `CONTROL_PORT` y `APP_URL` en ese archivo. El modo demo y la carga inicial usan datos ficticios. Para abrir una instalación vacía usa `CONTROL_DEMO=false` **antes** de inicializar volúmenes nuevos. La creación de usuarios en una instalación vacía se realiza desde una consola de administración. El registro público está deshabilitado por defecto.

## Operación

```powershell
docker compose ps -a
docker compose logs --tail 50 app auditor inicializar
docker compose run --rm pruebas
docker compose --profile experimental down
```

`down` conserva ambos volúmenes de MySQL y el volumen de archivos. Una nueva ejecución del script vuelve a levantar los servicios. La aplicación aparece en `127.0.0.1` y las dos bases permanecen en la red interna de Compose.

### Usuarios, identidad y exportación

- **Usuarios** aparece para el superadministrador. Desde allí puedes crear cuentas, cambiar el rol, asignar un almacén, restablecer contraseñas y desactivar accesos conservando su historial.
- **Ajustes** permite editar la identidad, los datos comerciales, series iniciales, stock mínimo de nuevos artículos, días de cobertura y reposición, formatos de papel y factores estacionales. El logo inicial puede reemplazarse por PNG, JPEG o WebP. Arrastra la vista previa o ajusta los controles, elige dónde mostrarlo y guarda.
- **Ajustes → Módulos** permite al superadministrador mostrar, ocultar o desactivar módulos para todos los usuarios. Ocultar retira sus accesos principales. Desactivar bloquea el módulo y conserva sus registros. Puedes restablecer la disponibilidad inicial desde esa sección.
- **Ajustes → Seguridad** permite al superadministrador elegir cuántas contraseñas incorrectas se permiten por correo y cuánto dura el bloqueo. Los valores iniciales son tres intentos en una ventana de cinco minutos y cinco minutos de bloqueo a partir del último fallo. **Restablecer ajustes** recupera los valores iniciales de identidad, encuadre, operación, impresión y seguridad con confirmación.
- **Auditoría → Todas las alertas de acceso** reúne los intentos de contraseña repetidos y los bloqueos. Para crear o editar usuarios, cambiar la política de acceso o restablecer ajustes, se pide confirmar la contraseña actual. La confirmación sirve durante cinco minutos en esa sesión.
- **Stock actual**, **Kárdex**, **Compras** y **Ventas** ofrecen PDF, Excel e impresión. Los detalles de compra y venta también ofrecen los tres formatos. **Imprimir** abre el diálogo del navegador. El comprobante térmico de venta admite 58 y 80 mm. Los PDF y la hoja de cálculo llevan la identidad configurada.

### Operaciones de inventario

- **Conteo físico** registra las cantidades medidas y el motivo. Gerencia confirma su contraseña para aprobar los ajustes o descartar el conteo.
- **Compras** y **Ventas** ofrecen devoluciones y anulaciones en el detalle del comprobante. El sistema conserva el original y registra el movimiento inverso con el motivo.
- **Órdenes de compra** permite emitir pedidos y recibirlos por partes. El tablero puede precargar un producto y una cantidad sugerida, descontando las unidades ya pedidas.
- **Transferencias** permite despachar desde el almacén asignado. **Arqueo y Caja** restringe la operación a la sede autorizada y calcula el efectivo esperado con las ventas netas del turno.
- **Respaldos** incluye las dos bases MySQL y los archivos. El manual documenta la restauración y la configuración de CAPTCHA opcional.

## Pronóstico experimental

### Reposición por almacén

El panel reúne el riesgo de agotamiento, la fecha estimada, los pedidos pendientes y las sugerencias de compra o traslado. El cálculo requiere ventas en al menos tres meses y usa la cobertura y el plazo de respaldo de **Ajustes → Operación e impresión**. Si hay al menos tres líneas completas del mismo producto, proveedor y almacén en los últimos doce meses, usa la mediana de días desde la emisión hasta la última recepción de cada línea. Las sugerencias de traslado requieren acceso al origen y al destino y conservan en origen las unidades necesarias para su propia cobertura.

El Scheduler archiva la primera previsión de cada mes de emisión, producto y almacén, con horizontes de uno a tres meses. Al cerrar un mes compara la previsión con las salidas por ventas del Kárdex y registra el primer día sin stock observado. El indicador del panel usa el horizonte de un mes y excluye los periodos con quiebre de stock. Se puede actualizar manualmente con `docker compose exec app php artisan control:pronostico`.

Las órdenes de compra admiten una fecha prevista de entrega. Cuando queda saldo fuera de la fecha prevista o estimada, el detalle permite preparar un borrador de seguimiento editable. **Resumen semanal** muestra los quiebres del Kárdex de la última semana cerrada y los conteos y retrasos pendientes al generar el reporte. Ambas redacciones funcionan con una plantilla local y Gemini puede complementar el texto a partir de señales generales. Los nombres, referencias, fechas y cantidades se agregan en Laravel.

### Integraciones y Gemini

Gemini es opcional. Crea una clave restringida a la API de Gemini en [Google AI Studio](https://aistudio.google.com/app/apikey), entra a **Ajustes → Claves API y permisos**, confirma tu identidad y configura la clave y el modelo. Los cambios del panel se aplican sin reiniciar Docker. Las variables `CONTROL_GEMINI_ENABLED`, `GEMINI_API_KEY` y `GEMINI_MODEL` siguen disponibles como configuración inicial.

Pulsa **Probar conexión** después de guardar para verificar la clave y el modelo efectivos con una [solicitud de generación](https://aistudio.google.com/api-reference/generate-content). La prueba envía una frase fija.

La misma pantalla administra Google OAuth, Cloudflare Turnstile y los permisos de la API de inventario. Las claves guardadas se cifran con la clave de la aplicación y solo aparece su estado. Conserva el `APP_KEY` junto con los respaldos de la base para poder recuperar esas credenciales. La banda de auditoría registra el actor y el tipo de cambio. Restablecer un servicio elimina su configuración del panel y vuelve a los valores iniciales del servidor. Los tokens personales se crean o revocan en **Integraciones API**. Los secretos de infraestructura de Docker y Reverb se administran en el despliegue.

### Comparación de modelos

El tablero usa el promedio ponderado estacional por defecto. Para comparar con Random Forest y LSTM, configura `CONTROL_PRONOSTICO_ML=true` en `.env` y ejecuta:

```powershell
docker compose --profile experimental up -d --build
```

El servicio de modelos opera dentro de la red de Docker. Los resultados ilustran el método y dependen de la cantidad y calidad de las ventas registradas.

## Historial de versiones

- [Historial de versiones y fuentes de la reconstrucción](CHANGELOG.md)
