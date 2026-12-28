"""Pruebas de despliegue sin red, perfil de Windows ni escrituras en el servidor."""
from pathlib import Path
from unittest import TestCase, main
from unittest.mock import patch, Mock
import ftplib
import os
import sys
import tempfile

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "tools"))
import production_ftps as client


class FakeSite:
    def __init__(self):
        self.data = {"manifest.webmanifest": b'{"name":"Camino al Reino"}',
                     "css/a.css": b"original", "css/b.css": b"igual"}
        self.actions = []

    def pwd(self):
        return "/htdocs"

    def query(self, action):
        return action()

    def retrbinary(self, cmd, callback, **kw):
        name = cmd.removeprefix("RETR ")
        if name not in self.data:
            raise ftplib.error_perm("550 missing")
        callback(self.data[name])

    def nlst(self, folder=""):
        prefix = folder + "/" if folder else ""
        return [name[len(prefix):].split("/")[0] for name in self.data if name.startswith(prefix)]

    def mkd(self, name):
        self.actions.append("mkdir " + name)

    def storbinary(self, cmd, stream, **kw):
        self.data[cmd.removeprefix("STOR ")] = stream.read()

    def rename(self, temp, target):
        self.actions.append(target)
        self.data[target] = self.data.pop(temp)

    def delete(self, temp):
        del self.data[temp]


class Deploy(TestCase):
    def setUp(self):
        folder = tempfile.TemporaryDirectory()
        self.addCleanup(folder.cleanup)
        self.root = Path(folder.name).resolve()
        self.enterContext(patch.object(client, "ROOT", self.root))
        self.enterContext(patch.dict(os.environ, LOCALAPPDATA=folder.name))
        self.site = FakeSite()
        files = ["data/releases.json", "service-worker.js", "css/a.css", "css/b.css", "imgs/new/a.svg"]
        for name in files:
            path = self.root / name
            path.parent.mkdir(exist_ok=True, parents=True)
            path.write_bytes(b"igual" if name.endswith("b.css") else b"nuevo")
        self.paths = client.select(files)

    def test_default_is_read_only(self):
        initial = self.site.data.copy()
        client.sync(self.site, self.paths)
        self.assertEqual(initial, self.site.data)
        self.assertFalse(self.site.actions)

    def test_publish_and_repeat(self):
        client.sync(self.site, self.paths, True)
        self.assertEqual(self.site.actions, ["css/a.css", "mkdir imgs", "mkdir imgs/new", "imgs/new/a.svg",
                                             "service-worker.js", "mkdir data", "data/releases.json"])
        backup, = (self.root / "CaminoAlReino/backups").iterdir()
        self.assertEqual((backup / "css/a.css").read_bytes(), b"original")
        self.site.actions.clear()
        client.sync(self.site, self.paths, True)
        self.assertFalse(self.site.actions)

    def test_interrupted_upload_preserves_original(self):
        initial = self.site.data.copy()
        def partial(cmd, stream, **kw):
            self.site.data[cmd.removeprefix("STOR ")] = stream.read(1)
        self.site.storbinary = partial
        with self.assertRaises(ValueError):
            client.sync(self.site, ["css/a.css"], True)
        self.assertEqual(initial, self.site.data)

    def test_verify_after_lost_upload_response(self):
        self.site.close = Mock()
        for data in (b"ok", b"o"):
            with self.subTest(data=data):
                def lost(cmd, stream, **kw):
                    key = cmd.removeprefix("STOR ")
                    self.assertTrue(key.endswith(".tmp"))
                    self.site.data[key] = data
                    raise EOFError()
                self.site.storbinary = lost
                name = "data/test.json"
                self.site.data[name] = b"old"
                if data == b"ok":
                    client.replace(self.site, name, b"ok")
                    self.assertEqual(self.site.data[name], b"ok")
                else:
                    with self.assertRaises(ValueError):
                        client.replace(self.site, name, b"ok")
                    self.assertEqual(self.site.data[name], b"old")
        self.assertEqual(self.site.close.call_count, 2)

    def test_wrong_project(self):
        self.site.data["manifest.webmanifest"] = b'{"name":"otro"}'
        with self.assertRaises(ValueError):
            client.sync(self.site, self.paths, True)
        self.assertFalse(self.site.actions)

    def test_private_paths(self):
        for name in ["php/includes/db.local.php", "tests/demo.php", "css/../index.php", "css/.env",
                     "data/dump.sql", "app/conf.local.php", "css/a.css\r\nDELE index.php"]:
            with self.assertRaisesRegex(ValueError, "excluida"):
                client.select([name])

    def test_concurrent_change(self):
        original = self.site.retrbinary
        def modified(cmd, callback, **kw):
            original(cmd, callback, **kw)
            if cmd == "RETR css/a.css":
                self.site.data["css/a.css"] = b"cambio remoto"
        self.site.retrbinary = modified
        with self.assertRaisesRegex(ValueError, "cambió"):
            client.sync(self.site, ["css/a.css"], True)
        self.assertFalse(self.site.actions)

    def test_retry_read(self):
        site = client.ProductionFTP("demo", "demo")
        site.open_site = Mock()
        with patch.object(client.time, "sleep"):
            self.assertEqual(site.query(Mock(side_effect=[EOFError(), b"ok"])), b"ok")
        self.assertEqual(site.open_site.call_count, 2)


if __name__ == "__main__":
    main()
