"""
UAT Disposisi berjenjang: Surat Masuk -> Kabag -> Staf (dua lapis).
Menguji juga pembatasan wewenang pelimpahan & visibilitas.
"""
import subprocess, os, re, sqlite3

U = "http://127.0.0.1:8020"
TMP = os.environ.get("LOCALAPPDATA") + "/Temp"
DB = "D:/Projects/carik2/database/database.sqlite"
HASIL = []

def cek(n, ok, d=""):
    HASIL.append((n, bool(ok), d))
    print(("  PASS  " if ok else "  FAIL  ") + n + ((" | " + d) if d else ""))

def curl(a):
    return subprocess.run(["curl","-s","--max-time","40"]+a, capture_output=True, text=True, errors="ignore").stdout

def login(u):
    jar = TMP + f"/d_{u}.jar"
    if os.path.exists(jar): os.remove(jar)
    h = curl(["-c", jar, U + "/login"])
    m = re.search(r'name="_token" value="([^"]+)"', h)
    t = m.group(1) if m else ""
    curl(["-b", jar, "-c", jar, "-o", "/dev/null", "-X", "POST", U + "/login",
          "-d", f"_token={t}&username={u}&password=password"])
    return jar

def tok(jar, path="/app/disposisi"):
    h = curl(["-b", jar, U + path])
    m = re.search(r'name="csrf-token" content="([^"]+)"', h)
    return m.group(1) if m else ""

def code(jar, p):
    return subprocess.run(["curl","-s","-o","/dev/null","-w","%{http_code}","-b",jar,
                           "--max-time","40", U+p], capture_output=True, text=True).stdout.strip()

def db(): return sqlite3.connect(DB)

print("=" * 72)
print("UAT DISPOSISI BERJENJANG")
print("=" * 72)

with db() as con:
    uid = {u: con.execute("select id from users where username=?", (u,)).fetchone()[0]
           for u in ["admin", "kabag1", "kasubbag1", "staf1", "staf2", "dirut", "kabag2"]}

# surat masuk untuk didisposisikan (ditujukan ke kabag)
with db() as con:
    con.execute("""insert into surat_masuks
        (nomor_surat, nomor_agenda, tanggal_surat, tanggal_diterima, pengirim, perihal,
         sifat, status, created_by, status_surat_id, tujuan_user_id, created_at, updated_at)
        values (?,?,date('now'),date('now'),?,?,?,?,?,?,?,datetime('now'),datetime('now'))""",
        ("UAT/DISP/001", "AG-DISP-1", "Dinas Uji", "Permohonan Data untuk Disposisi",
         "Biasa", "Diterima", uid["admin"], 2, uid["kabag1"]))
    con.commit()
    sid = con.execute("select id from surat_masuks where nomor_surat='UAT/DISP/001'").fetchone()[0]
print(f"\nSurat uji id={sid}, ditujukan ke kabag1")

# ---------------------------------------------------------------- 1
print("\n[1] Form disposisi")
kab = login("kabag1")
form = curl(["-b", kab, U + "/app/disposisi/create"])
cek("form terbuka", "Simpan" in form or "Tambah" in form)
for f in ["surat_masuk_id", "kepada_user_id", "instruksi", "prioritas"]:
    cek(f"field '{f}' ada", f'name="{f}"' in form)

# ---------------------------------------------------------------- 2
print("\n[2] Kabag mendisposisikan ke staf")
t = tok(kab, "/app/disposisi/create")
r = subprocess.run(["curl","-s","-o","/dev/null","-w","%{http_code}","-b",kab,"-c",kab,"--max-time","40",
                    "-X","POST", U+"/app/disposisi",
                    "-F", f"_token={t}", "-F", f"surat_masuk_id={sid}",
                    "-F", f"kepada_user_id={uid['kasubbag1']}",
                    "-F", "instruksi=Tolong siapkan datanya",
                    "-F", "prioritas=Tinggi",
                    "-F", "batas_waktu=2026-12-20"], capture_output=True, text=True)
with db() as con:
    d = con.execute("""select id, dari_user_id, kepada_user_id, status, step
                       from disposisis where surat_masuk_id=? and kepada_user_id=?
                       order by id desc""",
                    (sid, uid["kasubbag1"])).fetchone()
cek("disposisi tersimpan (302)", r.stdout.strip() == "302", f"HTTP {r.stdout.strip()}")
cek("record disposisi ada", d is not None)
if d:
    cek("pengirim disposisi = kabag", d[1] == uid["kabag1"], f"dari={d[1]}")
    cek("status awal Pending", d[3] == "Pending", f"status={d[3]}")
    cek("step = 1", d[4] == 1, f"step={d[4]}")
    did = d[0]
else:
    did = None

# ---------------------------------------------------------------- 3
print("\n[3] Staf penerima melihat disposisi; staf lain tidak")
h = curl(["-b", login("kasubbag1"), U + "/app/disposisi"])
cek("kasubbag1 (penerima) melihat disposisi", "Tolong siapkan datanya" in h)
h2 = curl(["-b", login("staf1"), U + "/app/disposisi"])
cek("staf1 TIDAK melihat disposisi orang lain", "Tolong siapkan datanya" not in h2)

# ---------------------------------------------------------------- 4
print("\n[4] Kasubbag melimpahkan lagi (disposisi lapis 2)")
stf = login("kasubbag1")
t = tok(stf, "/app/disposisi/create")
r = subprocess.run(["curl","-s","-o","/dev/null","-w","%{http_code}","-b",stf,"-c",stf,"--max-time","40",
                    "-X","POST", U+"/app/disposisi",
                    "-F", f"_token={t}", "-F", f"surat_masuk_id={sid}",
                    "-F", f"kepada_user_id={uid['staf2']}",
                    "-F", "instruksi=Lanjutkan ke bagian data",
                    "-F", "prioritas=Normal"], capture_output=True, text=True)
with db() as con:
    n = con.execute("select count(*) from disposisis where surat_masuk_id=? and dari_user_id=?",
                    (sid, uid["kasubbag1"])).fetchone()[0]
cek("pelimpahan lapis 2 tercatat", n > 0, f"jumlah={n} (HTTP {r.stdout.strip()})")

# ---------------------------------------------------------------- 5
print("\n[5] Staf tidak boleh melimpahkan ke direktur (hierarki)")
t = tok(stf, "/app/disposisi/create")
r = subprocess.run(["curl","-s","-o","/dev/null","-w","%{http_code}","-b",stf,"-c",stf,"--max-time","40",
                    "-X","POST", U+"/app/disposisi",
                    "-F", f"_token={t}", "-F", f"surat_masuk_id={sid}",
                    "-F", f"kepada_user_id={uid['dirut']}",
                    "-F", "instruksi=Lewati hierarki",
                    "-F", "prioritas=Normal"], capture_output=True, text=True)
with db() as con:
    n = con.execute("select count(*) from disposisis where surat_masuk_id=? and kepada_user_id=?",
                    (sid, uid["dirut"])).fetchone()[0]
cek("pelimpahan ke direktur DITOLAK", n == 0,
    f"HTTP {r.stdout.strip()}, tersimpan={n}")

print("\n" + "=" * 72)
lulus = sum(1 for _, ok, _ in HASIL if ok)
print(f"HASIL: {lulus}/{len(HASIL)} PASS")
for n, ok, d in HASIL:
    if not ok:
        print(f"  GAGAL: {n} | {d}")
print("=" * 72)
