"""
UAT gabungan: Notulensi, Buku Tamu, Arsip/Retensi.
HTTP nyata + pemeriksaan DB. Hasil dicetak per langkah.
"""
import subprocess, os, re, sqlite3, csv, io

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
    jar = TMP + f"/m_{u}.jar"
    if os.path.exists(jar): os.remove(jar)
    h = curl(["-c", jar, U + "/login"])
    m = re.search(r'name="_token" value="([^"]+)"', h)
    t = m.group(1) if m else ""
    curl(["-b", jar, "-c", jar, "-o", "/dev/null", "-X", "POST", U + "/login",
          "-d", f"_token={t}&username={u}&password=password"])
    return jar

def tok(jar, path):
    """Ambil token langsung dari halaman tujuan (bukan halaman lain)."""
    for p in [path, "/app/notulensi", "/app"]:
        h = curl(["-b", jar, U + p])
        m = re.search(r'name="csrf-token" content="([^"]+)"', h)
        if m:
            return m.group(1)
    return ""

def post(jar, path, fields, file=None, form_path=None):
    """Token diambil ulang tepat sebelum POST dari halaman form yang sama."""
    if form_path:
        fields = {**fields, "_token": tok(jar, form_path)}
    args = ["-b", jar, "-c", jar, "-o", "/dev/null", "-w", "%{http_code}", "--max-time", "40",
            "-X", "POST", U + path]
    for k, v in fields.items():
        args += ["-F", f"{k}={v}"]
    if file: args += ["-F", f"file=@{file};type=application/pdf"]
    return subprocess.run(["curl","-s"]+args, capture_output=True, text=True).stdout.strip()

def code(jar, p):
    return subprocess.run(["curl","-s","-o","/dev/null","-w","%{http_code}","-b",jar,
                           "--max-time","40", U+p], capture_output=True, text=True).stdout.strip()

def db(): return sqlite3.connect(DB)

adm = login("admin")
stf = login("staf1")
with db() as con:
    uid_adm = con.execute("select id from users where username='admin'").fetchone()[0]

print("=" * 72)
print("UAT NOTULENSI / BUKU TAMU / ARSIP")
print("=" * 72)

# ============================================================ NOTULENSI
print("\n[A] Notulensi: draft -> daftar")
t = tok(adm, "/app/notulensi/create")
r = post(adm, "/app/notulensi", {
    "tanggal": "2026-12-12", "tempat": "Ruang Rapat Utama",
    "agenda": "Rapat Koordinasi Bulanan", "pimpinan_rapat": "Direktur Utama",
    "notulis_id": str(uid_adm), "isi_notulensi": "Hasil rapat: sepakat menambah personel.",
}, form_path="/app/notulensi/create")
with db() as con:
    n = con.execute("""select id, status, notulis_id, created_by from notulensis
                       where agenda='Rapat Koordinasi Bulanan'""").fetchone()
cek("notulensi tersimpan", r in ("302", "200"), f"HTTP {r}")
cek("record notulensi ada", n is not None)
if n:
    cek("status awal Draft", n[1] == "Draft", f"status={n[1]}")
    cek("notulis & pembuat terisi", n[2] is not None and n[3] is not None, f"notulis={n[2]}, by={n[3]}")
h = curl(["-b", adm, U + "/app/notulensi"])
cek("daftar menampilkan agenda", "Rapat Koordinasi Bulanan" in h)

# ============================================================ BUKU TAMU
print("\n[B] Buku Tamu: impor CSV + verifikasi massal")
csv_path = TMP + "/tamu-uat.csv"
with open(csv_path, "w", newline="", encoding="utf-8") as f:
    w = csv.writer(f)
    w.writerow(["nama_lengkap", "instansi_asal", "no_hp", "nama_tujuan", "keperluan"])
    w.writerow(["Tamu UAT Satu", "PT Uji", "0811", "Kepala Bagian 1", "Menyerahkan dokumen"])
    w.writerow(["Tamu UAT Dua", "PT Uji", "0812", "Kepala Bagian 1", "Konsultasi"])

t = tok(adm, "/app/buku-tamu/impor")
r = subprocess.run(["curl","-s","-o","/dev/null","-w","%{http_code}","-b",adm,"-c",adm,"--max-time","40",
                    "-X","POST", U+"/admin/buku-tamu/impor",
                    "-F", f"_token={t}", "-F", f"berkas=@{csv_path};type=text/csv"],
                   capture_output=True, text=True).stdout.strip()
with db() as con:
    n = con.execute("select count(*) from buku_tamus where nama_lengkap like 'Tamu UAT%'").fetchone()[0]
cek("impor CSV berhasil", r in ("302","200") and n == 2, f"HTTP {r}, tersimpan={n}")

# verifikasi massal
with db() as con:
    ids = [x[0] for x in con.execute("select id from buku_tamus where nama_lengkap like 'Tamu UAT%'").fetchall()]
t = tok(adm, "/app/buku-tamu")
r = subprocess.run(["curl","-s","-o","/dev/null","-w","%{http_code}","-b",adm,"-c",adm,"--max-time","40",
                    "-X","POST", U+"/admin/buku-tamu/verifikasi-massal",
                    "-d", f"_token={t}&ids[]={ids[0]}&ids[]={ids[1]}&status=Selesai"],
                   capture_output=True, text=True).stdout.strip()
with db() as con:
    st = con.execute("select count(*) from buku_tamus where nama_lengkap like 'Tamu UAT%' and status='Selesai'").fetchone()[0]
cek("verifikasi massal bekerja", st == 2, f"HTTP {r}, selesai={st}")

# form publik buku tamu & rate limit
anon_code = subprocess.run(["curl","-s","-o","/dev/null","-w","%{http_code}","--max-time","25", U+"/buku-tamu"],
                           capture_output=True, text=True).stdout.strip()
cek("form publik buku tamu 200", anon_code == "200", f"HTTP {anon_code}")

# ============================================================ ARSIP
print("\n[C] Arsip & retensi")
with db() as con:
    k = con.execute("select id from klasifikasi_arsips limit 1").fetchone()
if not k:
    with db() as con:
        con.execute("""insert into klasifikasi_arsips (kode, nama, level, created_at, updated_at)
                       values ('UAT-01','Klasifikasi Uji',1,datetime('now'),datetime('now'))""")
        con.commit()
        k = con.execute("select id from klasifikasi_arsips limit 1").fetchone()
kid = k[0]

t = tok(adm, "/app/arsip/create")
r = post(adm, "/app/arsip", {
    "klasifikasi_arsip_id": kid, "nomor_arsip": "ARS/UAT/001",
    "nama_berkas": "Berkas Uji Retensi", "tanggal_cipta": "2026-12-12",
}, form_path="/app/arsip/create")
with db() as con:
    a = con.execute("""select id, status_arsip, tingkat_perkembangan, sifat_arsip
                       from arsips where nomor_arsip='ARS/UAT/001'""").fetchone()
cek("arsip tersimpan", r in ("302", "200"), f"HTTP {r}")
cek("record arsip ada", a is not None)
if a:
    cek("kolom wajib terisi otomatis", all(x for x in a[1:]), f"status={a[1]}, tingkat={a[2]}, sifat={a[3]}")

# uji perhitungan fase retensi
code_php = r'''<?php
require "vendor/autoload.php"; $app=require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$a = App\Models\Arsip::where("nomor_arsip","ARS/UAT/001")->first();
if (!$a) { echo "TIDAK ADA"; exit; }
foreach (["fase","tahun_aktif_terakhir","faseRetensi"] as $m) {
    if (method_exists($a, $m)) { echo $m, "=", json_encode($a->$m()), "\n"; }
}
echo "status_arsip=", $a->status_arsip, "\n";
echo "retensi_aktif_klasifikasi=", $a->klasifikasiArsip->retensi_aktif ?? "-", "\n";
'''
open("D:/Projects/carik2/tools/_a.php","w",encoding="utf-8").write(code_php)
rr = subprocess.run(["C:/Users/IT-LAPTOP/AppData/Local/php85/php.exe","tools/_a.php"],cwd="D:/Projects/carik2",capture_output=True,text=True)
print("   (info retensi:", rr.stdout.replace("\n","; ")[:200], ")")

cek("daftar arsip 200", code(adm, "/app/arsip") == "200")
cek("staf hanya boleh LIHAT arsip (create 403)", code(stf, "/app/arsip/create") == "403" and code(stf, "/app/arsip") == "200")

print("\n" + "=" * 72)
lulus = sum(1 for _, ok, _ in HASIL if ok)
print(f"HASIL: {lulus}/{len(HASIL)} PASS")
for n, ok, d in HASIL:
    if not ok: print(f"  GAGAL: {n} | {d}")
print("=" * 72)
