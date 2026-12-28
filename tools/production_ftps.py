"""Cliente FTPS del juego. Ejecutar con tools/production.ps1 desde Windows."""
import argparse
import ftplib
import hashlib
import io
import json
import os
from pathlib import Path
import re
import secrets
import ssl
import sys
import time
from datetime import datetime

ROOT = Path(__file__).resolve().parents[1]
HOST = "ftpupload.net"
PUBLIC = {"index.php", "offline.html", "service-worker.js", "manifest.webmanifest"}
TREES = ("admin/", "app/", "css/", "data/", "imgs/", "includes/", "js/",
         "php/api/", "php/includes/", "sonidos/")
TYPES = set("php css js json webp png jpg jpeg svg gif avif mp3 mp4 wav ogg webm woff woff2 ttf".split())
LAST = {"service-worker.js": 1, "data/releases.json": 2}


class ProductionFTP(ftplib.FTP_TLS):
    """Vincula cada canal pasivo a la sesión TLS del canal de control."""
    def __init__(self, user, password):
        super().__init__(context=ssl.create_default_context(), timeout=30)
        self.credentials = user, password

    def open_site(self):
        self.connect(HOST, 21)
        self.auth()
        self.login(*self.credentials)
        self.prot_p()
        self.cwd("/htdocs")
        if self.pwd() != "/htdocs":
            raise ValueError("Directorio de producción incorrecto.")
        self.voidcmd("TYPE I")

    def query(self, operation):
        # Un canal pasivo puede cerrarse antes del saludo TLS. Solo repetir lecturas.
        for attempt in range(3):
            try:
                if self.sock is None:
                    self.open_site()
                return operation()
            except ssl.SSLCertVerificationError:
                raise
            except (EOFError, ssl.SSLEOFError, ConnectionError, TimeoutError, ftplib.error_temp):
                self.close()
                if attempt == 2:
                    raise
                print("Reconectando para repetir la lectura…", flush=True)
                time.sleep(2 ** attempt)

    def ntransfercmd(self, cmd, rest=None):
        if not self._prot_p:
            raise ValueError("Se requiere PROT P.")
        conn, size = ftplib.FTP.ntransfercmd(self, cmd, rest)
        try:
            return self.context.wrap_socket(conn, server_hostname=self.host,
                                            session=self.sock.session), size
        except Exception:
            conn.close()
            raise


def select(files):
    paths = []
    for name in files:
        name = name.replace("\\", "/")
        parts = name.split("/")
        if (not all(re.fullmatch(r"[\w-][\w .-]*", p) and not p.endswith((".", " ")) for p in parts)
                or name not in PUBLIC and not (name.startswith(TREES) and name.split(".")[-1] in TYPES)
                or any(p.lower() in {"db.local.php", "db.php", "tests", "test", "backups", "node_modules"}
                       or ".local." in p.lower() for p in parts)):
            raise ValueError(f"Ruta excluida: {name!r}")
        local = ROOT / name
        if not local.is_file() or not local.resolve().is_relative_to(ROOT):
            raise ValueError(f"Archivo local inválido: {name}")
        if local.resolve().relative_to(ROOT).as_posix() != name:
            raise ValueError(f"Comprueba mayúsculas y enlaces: {name}")
        paths.append(name)
    return sorted(dict.fromkeys(paths), key=lambda p: LAST.get(p, 0))


def read(ftp, name):
    def download():
        data = io.BytesIO()
        ftp.retrbinary("RETR " + name, data.write, blocksize=65536)
        return data.getvalue()
    return ftp.query(download)


def children(ftp, folder):
    items = ftp.query(lambda: ftp.nlst(folder) if folder else ftp.nlst())
    return {item.rstrip("/").split("/")[-1] for item in items}


def previous(ftp, name, folders):
    # No confundir un error de lectura o de permisos con un archivo nuevo.
    try:
        return read(ftp, name)
    except ftplib.error_perm as error:
        if not str(error).startswith("550"):
            raise
    parent = ""
    for part in name.split("/"):
        if parent not in folders:
            folders[parent] = children(ftp, parent)
        if part not in folders[parent]:
            return None
        parent = f"{parent}/{part}" if parent else part
    raise ValueError(f"El archivo existe y no pudo leerse: {name}")


def digest(data):
    return hashlib.sha256(data).hexdigest() if data is not None else None


def replace(ftp, name, data):
    folder, _, filename = name.rpartition("/")
    suffix = ".tmp" if Path(filename).suffix in {".webp", ".json", ".png"} else Path(filename).suffix
    temp = (folder + "/" if folder else "") + ".car-" + secrets.token_hex(12) + suffix
    # .htaccess impide servir archivos ocultos. Si RNTO falla, conservar el original.
    try:
        try:
            ftp.storbinary("STOR " + temp, io.BytesIO(data), blocksize=65536)
        except (EOFError, ssl.SSLEOFError, ConnectionError, TimeoutError):
            # Un cierre prematuro no confirma si el servidor terminó la escritura.
            # Reconectar solo para leer el temporal y exigir igualdad completa.
            ftp.close()
        received = read(ftp, temp)
        if received != data:
            raise ValueError(f"Transferencia incompleta: {name} ({len(received)} de {len(data)} bytes)")
        ftp.rename(temp, name)
    except Exception:
        try:
            ftp.delete(temp)
        except (ftplib.Error, OSError, EOFError, AttributeError):
            print("Revisar temporal:", temp, file=sys.stderr)
        raise
    if read(ftp, name) != data:
        raise ValueError(f"No se verificó el destino: {name}")


def sync(ftp, paths, publish=False):
    if ftp.pwd() != "/htdocs" or json.loads(read(ftp, "manifest.webmanifest"))["name"] != "Camino al Reino":
        raise ValueError("El destino no coincide con Camino al Reino.")
    print("Camino al Reino · /htdocs ·", "publicación" if publish else "solo lectura")
    folders, plan = {}, {}
    backup = None
    for name in paths:
        before = previous(ftp, name, folders)
        after = digest((ROOT / name).read_bytes())
        if digest(before) == after:
            print("Igual:", name)
            continue
        print("Nuevo:" if before is None else "Cambio:", name)
        plan[name] = {"previous": digest(before), "local": after}
        if publish:
            if backup is None:
                stamp = datetime.now().strftime("%Y%m%d-%H%M%S-%f")
                backup = Path(os.environ["LOCALAPPDATA"]) / "CaminoAlReino" / "backups" / stamp
                backup.mkdir(parents=True, exist_ok=False)
                print("Respaldo:", backup, flush=True)
            if before is not None:
                copy = backup / name
                copy.parent.mkdir(parents=True, exist_ok=True)
                copy.write_bytes(before)
                if digest(copy.read_bytes()) != plan[name]["previous"]:
                    raise ValueError("El respaldo no coincide con el original.")
    print(f"{len(plan)} cambios en {len(paths)} archivos seleccionados.")
    if not publish or not plan:
        return
    (backup / "plan.json").write_text(json.dumps(plan, indent=2), encoding="utf8")
    for name, hashes in plan.items():
        data = (ROOT / name).read_bytes()
        current = {}
        if digest(data) != hashes["local"] or digest(previous(ftp, name, current)) != hashes["previous"]:
            raise ValueError(f"El archivo cambió durante la preparación: {name}")
        parent = ""
        new_parents = name.split("/")[:-1] if hashes["previous"] is None else []
        for part in new_parents:
            directory = f"{parent}/{part}" if parent else part
            if part not in current.get(parent, set()):
                ftp.mkd(directory)
            parent = directory
        with (backup / "operaciones.txt").open("a", encoding="utf8") as log:
            print("Inicio", name, file=log, flush=True)
            replace(ftp, name, data)
            print("Verificado", name, file=log)
        print("Verificado:", name, flush=True)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--publish", action="store_true")
    parser.add_argument("files", nargs="*")
    args = parser.parse_args()
    paths = select(args.files)
    if args.publish and not paths:
        parser.error("Publicar requiere una lista de archivos.")
    if sys.stdin.isatty():
        parser.error("Usa tools/production.ps1.")
    user = sys.stdin.buffer.readline().decode("utf8").strip()
    password = sys.stdin.buffer.readline().decode("utf8").rstrip("\r\n")
    if not re.fullmatch(r"if0_[0-9]+", user) or not password:
        raise ValueError("Perfil incompleto.")
    with ProductionFTP(user, password) as ftp:
        ftp.open_site()
        print(HOST, ftp.sock.version())
        sync(ftp, paths, args.publish)


if __name__ == "__main__":
    try:
        main()
    except (ftplib.Error, OSError, ValueError, EOFError, KeyError) as error:
        sys.exit(f"FTPS detenido: {error}")
