"""Respaldo consistente y restauración aislada de Control."""

import argparse
import gzip
import hashlib
import json
import re
import shutil
import subprocess
import tarfile
from datetime import datetime, timezone
from pathlib import Path
from uuid import uuid4


RAIZ = Path(__file__).resolve().parent.parent
BASES = ("db", "db-auditoria")
ARCHIVOS = "archivos.tar.gz"
MYSQL = 'export MYSQL_PWD="$MYSQL_ROOT_PASSWORD"; '


def docker(*args, stdin=None, stdout=None):
    return subprocess.run(
        ["docker", *args], cwd=RAIZ, stdin=stdin, stdout=stdout or subprocess.PIPE, check=True,
    ).stdout


def compose(proyecto, *args, **streams):
    return docker(*argumentos_compose(proyecto, *args), **streams)


def argumentos_compose(proyecto, *args):
    prefijo = ("--project-name", proyecto) if proyecto else ()
    return ("compose", *prefijo, *args)


def volcar_base(proyecto, servicio, ruta):
    comando = argumentos_compose(proyecto, "exec", "-T", servicio, "sh", "-ec", MYSQL + '''
        exec mysqldump -u root --single-transaction --routines --events --triggers
    '''.strip() + ' --set-gtid-purged=OFF --no-tablespaces "$MYSQL_DATABASE"')
    with subprocess.Popen(["docker", *comando], cwd=RAIZ, stdout=subprocess.PIPE) as proceso:
        with gzip.open(ruta, "wb") as salida:
            shutil.copyfileobj(proceso.stdout, salida)
        if proceso.wait() != 0:
            raise subprocess.CalledProcessError(proceso.returncode, comando)


def importar_base(proyecto, servicio, ruta):
    comando = argumentos_compose(proyecto, "exec", "-T", servicio, "sh", "-ec",
                                  MYSQL + 'exec mysql -u root "$MYSQL_DATABASE"')
    with subprocess.Popen(["docker", *comando], cwd=RAIZ, stdin=subprocess.PIPE) as proceso:
        with gzip.open(ruta, "rb") as entrada, proceso.stdin:
            shutil.copyfileobj(entrada, proceso.stdin)
        if proceso.wait() != 0:
            raise subprocess.CalledProcessError(proceso.returncode, comando)


def consulta(proyecto, servicio, sql):
    return compose(
        proyecto, "exec", "-T", servicio, "sh", "-c",
        MYSQL + 'exec mysql -u root -BN "$MYSQL_DATABASE" -e "$1"', "mysql", sql,
    ).decode().splitlines()


def huella(flujo):
    return hashlib.file_digest(flujo, "sha256").hexdigest()


def estado_base(proyecto, servicio):
    registros = {}
    for tabla in consulta(proyecto, servicio, "SHOW TABLES"):
        if not re.fullmatch(r"[A-Za-z0-9_]+", tabla):
            raise ValueError(f"Nombre de tabla inválido: {tabla!r}")
        registros[tabla] = int(consulta(proyecto, servicio, f"SELECT COUNT(*) FROM `{tabla}`")[0])
    triggers = consulta(proyecto, servicio, """
        SELECT TRIGGER_NAME FROM information_schema.TRIGGERS
        WHERE TRIGGER_SCHEMA = DATABASE() ORDER BY TRIGGER_NAME
    """)
    return {"tablas": registros, "triggers": triggers}


def estado_archivos(ruta):
    archivos = {}
    with tarfile.open(ruta, "r:gz") as archivo:
        for entrada in archivo:
            nombre = Path(entrada.name)
            if nombre.is_absolute() or ".." in nombre.parts or "\\" in entrada.name:
                raise ValueError(f"Ruta inválida en los archivos: {entrada.name!r}")
            if entrada.isfile():
                if entrada.name in archivos:
                    raise ValueError(f"Archivo repetido: {entrada.name!r}")
                with archivo.extractfile(entrada) as contenido:
                    archivos[entrada.name] = huella(contenido)
            elif not entrada.isdir():
                raise ValueError(f"Tipo de archivo inválido: {entrada.name!r}")
    return archivos


def exportar_archivos(proyecto, ruta):
    with ruta.open("wb") as salida:
        compose(proyecto, "run", "--rm", "--no-deps", "-T", "--entrypoint", "tar",
                "inicializar", "-czf", "-", "-C", "/var/www/html/storage/app", ".", stdout=salida)


def crear(proyecto, ruta):
    directorio_bloqueo = RAIZ / "respaldos"
    directorio_bloqueo.mkdir(exist_ok=True)
    bloqueo = directorio_bloqueo / ".respaldo-en-curso"
    with bloqueo.open("x", encoding="utf-8") as archivo:
        archivo.write("Respaldo de Control en curso.\n")
    try:
        return capturar(proyecto, ruta)
    finally:
        bloqueo.unlink()


def capturar(proyecto, ruta):
    ahora = datetime.now(timezone.utc)
    respaldo = ruta / ("control-" + ahora.strftime("%Y%m%dT%H%M%SZ") + "-" + uuid4().hex[:6])
    respaldo.mkdir(parents=True)
    activos = set(compose(proyecto, "ps", "--status", "running", "--services").decode().split())
    if not set(BASES) <= activos:
        raise ValueError("Las dos bases de datos deben estar activas para crear el respaldo.")
    escritores = sorted(activos & {"app", "auditor", "scheduler", "worker", "reverb"})
    manifiesto = {"version": 1, "fecha_utc": ahora.isoformat(), "bases": {}, "sha256": {}}

    try:
        if escritores:
            compose(proyecto, "stop", *escritores)
        for servicio in BASES:
            manifiesto["bases"][servicio] = estado_base(proyecto, servicio)
            volcar_base(proyecto, servicio, respaldo / (servicio + ".sql.gz"))
        exportar_archivos(proyecto, respaldo / ARCHIVOS)
    finally:
        if escritores:
            compose(proyecto, "start", *escritores)

    manifiesto["archivos"] = estado_archivos(respaldo / ARCHIVOS)
    for nombre in (ARCHIVOS, *(servicio + ".sql.gz" for servicio in BASES)):
        with (respaldo / nombre).open("rb") as flujo:
            manifiesto["sha256"][nombre] = huella(flujo)
    (respaldo / "manifiesto.json").write_text(json.dumps(manifiesto, ensure_ascii=False, indent=2), encoding="utf-8")
    print(f"Respaldo completo: {respaldo}", flush=True)
    return respaldo


def restaurar(respaldo, proyecto, prueba):
    manifiesto = json.loads((respaldo / "manifiesto.json").read_text(encoding="utf-8"))
    if manifiesto.get("version") != 1:
        raise ValueError("Versión de respaldo incompatible.")
    for nombre in (ARCHIVOS, *(servicio + ".sql.gz" for servicio in BASES)):
        with (respaldo / nombre).open("rb") as flujo:
            if huella(flujo) != manifiesto["sha256"][nombre]:
                raise ValueError(f"El archivo {nombre} no coincide con el manifiesto.")
    if estado_archivos(respaldo / ARCHIVOS) != manifiesto["archivos"]:
        raise ValueError("El contenido del archivo adjunto no coincide con el manifiesto.")

    if not re.fullmatch(r"control-restauracion-[a-z0-9-]+", proyecto):
        raise ValueError("Usa un proyecto nuevo con prefijo control-restauracion-.")
    filtro = f"label=com.docker.compose.project={proyecto}"
    if docker("volume", "ls", "-q", "--filter", filtro).strip() or docker("ps", "-aq", "--filter", filtro).strip():
        raise ValueError(f"El proyecto {proyecto} ya contiene volúmenes o contenedores.")

    try:
        compose(proyecto, "up", "-d", "--wait", "--wait-timeout", "150", *BASES)
        for servicio in BASES:
            importar_base(proyecto, servicio, respaldo / (servicio + ".sql.gz"))
            if estado_base(proyecto, servicio) != manifiesto["bases"][servicio]:
                raise ValueError(f"La base restaurada {servicio} difiere del respaldo.")
        with (respaldo / ARCHIVOS).open("rb") as entrada:
            compose(proyecto, "run", "--rm", "--no-deps", "-T", "--entrypoint", "tar",
                    "inicializar", "-xzf", "-", "-C", "/var/www/html/storage/app", stdin=entrada)
        comprobacion = respaldo / f".{proyecto}.tar.gz"
        try:
            exportar_archivos(proyecto, comprobacion)
            if estado_archivos(comprobacion) != manifiesto["archivos"]:
                raise ValueError("Los archivos restaurados difieren del respaldo.")
        finally:
            comprobacion.unlink(missing_ok=True)
        print(f"Restauración verificada: {proyecto}", flush=True)
        for servicio, base in manifiesto["bases"].items():
            print(f"  {servicio}: {len(base['tablas'])} tablas, {sum(base['tablas'].values())} filas y {len(base['triggers'])} triggers")
        print(f"  Archivos verificados: {len(manifiesto['archivos'])}")
    finally:
        if prueba:
            compose(proyecto, "down", "--volumes")
        else:
            compose(proyecto, "stop", *BASES)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    comandos = parser.add_subparsers(dest="accion", required=True)
    for accion in ("crear", "probar-restauracion", "restaurar"):
        comando = comandos.add_parser(accion)
        if accion == "crear":
            comando.add_argument("--directorio", type=Path, default=RAIZ / "respaldos")
        else:
            comando.add_argument("copia", type=Path)
        if accion != "probar-restauracion":
            comando.add_argument("--proyecto", required=accion == "restaurar")
    args = parser.parse_args()
    try:
        if args.accion == "crear":
            crear(args.proyecto, args.directorio.resolve())
        else:
            prueba = args.accion == "probar-restauracion"
            proyecto = "control-restauracion-prueba-" + uuid4().hex[:12] if prueba else args.proyecto
            restaurar(args.copia.resolve(), proyecto, prueba)
    except (OSError, KeyError, ValueError, subprocess.CalledProcessError, tarfile.TarError) as error:
        parser.exit(1, f"Error: {error}\n")


if __name__ == "__main__":
    main()
