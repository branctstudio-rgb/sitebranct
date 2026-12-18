from pathlib import Path
from unittest import TestCase
from unittest.mock import patch
from tempfile import TemporaryDirectory
import importlib.util
import os
import subprocess

ROOT = Path(__file__).resolve().parents[2]
spec = importlib.util.spec_from_file_location("release", ROOT / "scripts/deploy/publish-v2.py")
release = importlib.util.module_from_spec(spec)
spec.loader.exec_module(release)
VERSION = "a" * 40 + "-42-1"
SOURCE = ROOT / "site-v2"
LEGACY = (ROOT / ".htaccess").read_bytes()


class Storage:
    def __init__(self):
        self.files = {release.ACTIVE: LEGACY}
        self.folders = {release.DOMAIN, release.WEB}

    def __enter__(self):
        return self

    def __exit__(self, *args):
        pass

    def mkd(self, folder):
        assert folder.rsplit("/", 1)[0] in self.folders
        self.folders.add(folder)

    def retrbinary(self, command, write):
        write(self.files[command[5:]])

    def storbinary(self, command, data):
        path = command[5:]
        assert path.rsplit("/", 1)[0] in self.folders
        self.files[path] = data.read()

    def rename(self, old, new):
        assert new == release.ACTIVE
        self.files[new] = self.files.pop(old)


class ReleaseTest(TestCase):
    def run_release(self, storage, verify):
        with patch.object(release, "connect", return_value=storage), patch.object(release, "check", verify):
            release.publish(SOURCE, VERSION)

    def test_release(self):
        storage = Storage()
        self.run_release(storage, lambda *args: None)
        self.assertIn(VERSION.encode(), storage.files[release.ACTIVE])
        self.assertEqual(storage.files[release.HISTORY + "/" + VERSION + "/previous.htaccess"], LEGACY)
        public = [path for path in storage.files if path.startswith(release.WEB + "/")]
        self.assertFalse(any("/app/" in path or "/content/" in path or "/var/" in path for path in public))
        self.assertEqual(len([p for p in public if p.endswith(".php")]), 1)

    def test_failure_after_switch_restores_previous_version(self):
        storage = Storage()

        def verify(url, *args):
            if "/pt/websites/" in url:
                self.assertIn(VERSION.encode(), storage.files[release.ACTIVE])
                raise RuntimeError("simulated failure")

        with self.assertRaisesRegex(RuntimeError, "simulated failure"):
            self.run_release(storage, verify)
        self.assertEqual(storage.files[release.ACTIVE], LEGACY)

    def test_unknown_rules_abort_before_first_write(self):
        storage = Storage()
        storage.files[release.ACTIVE] = LEGACY + b"\n# hosting rule"
        before = storage.files.copy(), storage.folders.copy()
        with self.assertRaisesRegex(RuntimeError, "Unrecognised active rules"):
            self.run_release(storage, lambda *args: None)
        self.assertEqual((storage.files, storage.folders), before)

    def test_recognise_only_exact_previous_release(self):
        _, old = release.prepare(SOURCE, "b" * 40 + "-16-1")
        _, routes = release.prepare(SOURCE, VERSION)
        release.validate_previous(old, routes, VERSION)
        with self.assertRaises(RuntimeError):
            release.validate_previous(old + b"# changed", routes, VERSION)

    def test_no_external_redirect_during_smoke_tests(self):
        handler = release.InstitutionalRedirect()
        for url in ["https://example.invalid/", "http://branct.com/", "https://app.branct.com/"]:
            with self.assertRaisesRegex(RuntimeError, "Unexpected redirect"):
                handler.redirect_request(None, None, 302, "", {}, url)

    def test_concurrent_change_not_overwritten(self):
        storage = Storage()
        def verify(*args):
            storage.files[release.ACTIVE] = b"concurrent"
        with self.assertRaisesRegex(RuntimeError, "Concurrent change"):
            self.run_release(storage, verify)
        self.assertEqual(storage.files[release.ACTIVE], b"concurrent")

    def test_php_release(self):
        files, routes = release.prepare(SOURCE, VERSION)
        with TemporaryDirectory() as d:
            base = Path(d)
            for path, data in files.items():
                target = base / path.removeprefix(release.DOMAIN + "/")
                target.parent.mkdir(parents=True, exist_ok=True)
                target.write_bytes(data)
            (base / "branct-var").mkdir()
            script = base / "public_html/branct-static" / VERSION / "index.php"
            for locale in ("pt", "it", "hr", "en"):
                for page in ("", "crm/", "websites/", "automacao/", "portfolio/arboristra/", "blog/"):
                    path = "/" + locale + "/" + page
                    result = subprocess.check_output([os.getenv("PHP_BIN", "php"), "-r",
                        '$_SERVER["REQUEST_URI"]=$argv[1];require $argv[2];', path, str(script)])
                    self.assertIn(b'data-preview="0"', result)
                    self.assertIn(VERSION.encode(), result)
                    self.assertNotIn(b'class="sample"', result)
                    self.assertNotIn(b'127.0.0.1', result)
            self.assertEqual(routes.count((VERSION + "/index.php [END]").encode()), 2)
