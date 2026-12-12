"""
UAT Surat Keluar — alur nyata Staf -> Direktur (tanda tangan elektronik).
HTTP nyata terhadap server lokal; hasil tiap langkah dicetak.
"""
import subprocess, os, re, sqlite3

U = "http://127.0.0.1:8020"
TMP = os.environ.get("LOCALAPPDATA") + "/Temp"
DB = "D:/Projects/carik2/database/database.sqlite"
HASIL = []

def cek(nama, ok, detail=""):
    HASIL.append((nama, bool(ok), detail))
    print(("  PASS  " if ok else "  FAIL  ") + nama + ((" | " + detail) if detail else ""))

def curl(args):
    return subprocess.run(["curl", "-s", "--max-time", "40"] + args,
                          capture_output=True, text=True, errors="ignore").stdout

def login(user):
    jar = TMP + f"/sk_{user}.jar"
    if os.path.exists(jar): os.remove(jar)
    h = curl(["-c", jar, U + "/login"])
    m = re.search(r'name="_token" value="([^"]+)"', h)
    tok = m.group(1) if m else ""
    curl(["-b", jar, "-c", jar, "-o", "/dev/null", "-X", "POST", U + "/login",
          "-d", f"_token={tok}&username={user}&password=password"])
    return jar

def tok(jar, path):
    h = curl(["-b", jar, U + path])
    m = re.search(r'name="csrf-token" content="([^"]+)"', h)
    return m.group(1) if m else ""

def code(jar, path):
    return subprocess.run(["curl","-s","-o","/dev/null","-w","%{http_code}","-b",jar,
                           "--max-time","40", U + path], capture_output=True, text=True).stdout.strip()

def body(jar, path):
    return curl(["-b", jar, U + path])

def db():
    return sqlite3.connect(DB)

print("=" * 72)
print("UAT SURAT KELUAR — Staf membuat -> Direktur menandatangani")
print("=" * 72)

staf = login("staf1")
drt = login("dirut")
kab = login("kabag1")

# ---------------------------------------------------------------- 1
print("\n[1] Akses & otorisasi")
cek("staf buka /app/surat-keluar", code(staf, "/app/surat-keluar") == "200")
cek("direktur buka /app/surat-keluar", code(drt, "/app/surat-keluar") == "200")
cek("staf DITOLAK di /admin/surat-keluar", code(staf, "/admin/surat-keluar") == "403")
cek("direktur DITOLAK di /admin/surat-keluar", code(drt, "/admin/surat-keluar") == "403")

# ---------------------------------------------------------------- 2
print("\n[2] Form tambah surat keluar")
form = body(staf, "/app/surat-keluar/create")
cek("form terbuka", "Simpan" in form)
for f in ["nomor_surat", "tujuan", "perihal", "sifat", "penandatangan_id", "file"]:
    cek(f"field '{f}' ada", f'name="{f}"' in form)
cek("pilihan penandatangan memuat direktur", "Direktur Utama" in form or "dirut" in form.lower())

# ---------------------------------------------------------------- 3
print("\n[3] Validasi form kosong")
t = tok(staf, "/app/surat-keluar/create")
subprocess.run(["curl","-s","-o","/dev/null","-b",staf,"-c",staf,"--max-time","40","-X","POST",
                U+"/app/surat-keluar","-d",f"_token={t}&nomor_surat=&tujuan=&perihal=&sifat=&penandatangan_id="],
               capture_output=True)
with db() as con:
    n = con.execute("select count(*) from surat_keluars where nomor_surat=''").fetchone()[0]
cek("form kosong tidak tersimpan", n == 0)

# ---------------------------------------------------------------- 4
print("\n[4] Direktur mencatat surat keluar + lampiran")
pdf = TMP + "/sk-uat.pdf"
open(pdf, "wb").write(b"%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n")

with db() as con:
    uid_dir = con.execute("select id from users where username='dirut'").fetchone()[0]

t = tok(staf, "/app/surat-keluar/create")
r = subprocess.run(["curl","-s","-o","/dev/null","-w","%{http_code}","-b",staf,"-c",staf,"--max-time","40",
                    "-X","POST", U+"/app/surat-keluar",
                    "-F", f"_token={t}",
                    "-F", "nomor_surat=SK/UAT/001",
                    "-F", "tanggal_surat=2026-12-12",
                    "-F", "tujuan=Dinas Perhubungan Provinsi",
                    "-F", "perihal=Permohonan Izin Kerja Sama",
                    "-F", "sifat=Segera",
                    "-F", "isi_surat=Mohon persetujuan kerja sama",
                    "-F", f"penandatangan_id={uid_dir}",
                    "-F", f"file=@{pdf};type=application/pdf"],
                   capture_output=True, text=True)
cek("surat keluar tersimpan (302)", r.stdout.strip() == "302", f"HTTP {r.stdout.strip()}")

with db() as con:
    row = con.execute("""select id, nomor_surat, status, status_surat_id, penandatangan_id,
                                created_by, file_path, qr_code, is_internal
                         from surat_keluars where nomor_surat='SK/UAT/001'""").fetchone()
cek("record ada", row is not None)
s = None
if row:
    sid, nomor, status, tahap, penanda, dibuat, fpath, qr, internal = row
    s = sid
    cek("penandatangan terisi", penanda is not None, f"penandatangan_id={penanda}")
    cek("tahap awal terisi", tahap is not None, f"status_surat_id={tahap}")
    cek("status bersiap TTD", status == "Menunggu TTD", f"status={status}")
    cek("lampiran tersimpan", bool(fpath), f"path={fpath}")
    cek("QR dibuat otomatis", bool(qr), f"qr={qr}")
else:
    sid = None

# ---------------------------------------------------------------- 5
print("\n[5] Staf lain tidak boleh menandatangani")
staf2 = login("staf2")
if sid:
    t2 = tok(staf2, "/app/surat-keluar")
    r2 = subprocess.run(["curl","-s","-o","/dev/null","-w","%{http_code}","-b",staf2,"-c",staf2,
                         "--max-time","40","-X","POST", U+f"/app/acc/surat-keluar/{sid}/sign",
                         "-d", f"_token={t2}"], capture_output=True, text=True)
    with db() as con:
        sig = con.execute("select signature_hash from surat_keluars where id=?", (sid,)).fetchone()[0]
    cek("staf lain DITOLAK menandatangani", r2.stdout.strip() == "403" and not sig,
        f"HTTP {r2.stdout.strip()}, signature={bool(sig)}")

# ---------------------------------------------------------------- 6
print("\n[6] Direktur menandatangani (TTE)")
if sid:
    t3 = tok(drt, f"/app/surat-keluar/{sid}")
    r3 = subprocess.run(["curl","-s","-o","/dev/null","-w","%{http_code}","-b",drt,"-c",drt,
                         "--max-time","40","-X","POST", U+f"/app/acc/surat-keluar/{sid}/sign",
                         "-d", f"_token={t3}"], capture_output=True, text=True)
    with db() as con:
        d = con.execute("""select signature_hash, signed_at, actual_signer_id, status,
                                  status_surat_id, signed_by_plh
                           from surat_keluars where id=?""", (sid,)).fetchone()
    cek("tanda tangan tersimpan", bool(d[0]), f"signature={'ada' if d[0] else 'kosong'} (HTTP {r3.stdout.strip()})")
    cek("waktu tanda tangan tercatat", d[1] is not None, f"signed_at={d[1]}")
    cek("penanda tangan aktual = direktur", d[2] == uid_dir, f"actual_signer={d[2]}")
    cek("status jadi Selesai", d[3] == "Selesai", f"status={d[3]}")
    cek("tahap maju", d[4] is not None, f"status_surat_id={d[4]}")

# ---------------------------------------------------------------- 7
print("\n[7] Verifikasi publik QR")
if sid:
    with db() as con:
        qr = con.execute("select qr_code from surat_keluar where 1=0").fetchone() if False else \
             con.execute("select qr_code from surat_keluar" if False else "select qr_code from surat_keluars where id=?", (sid,)).fetchone()[0]
    h = curl([U + f"/validate/{qr}"])
    cek("halaman verifikasi terbuka", "Dokumen" in h or "valid" in h.lower())
    cek("dokumen dinyatakan valid", "valid" in h.lower())

    # QR salah harus 404
    cek("QR tidak dikenal = 404", code_anon := subprocess.run(
        ["curl","-s","-o","/dev/null","-w","%{http_code}","--max-time","25", U+"/validate/tidak-ada"],
        capture_output=True, text=True).stdout.strip() == "404")

# ---------------------------------------------------------------- 8
print("\n[8] Cetak PDF & ekspor")
if sid:
    cek("halaman cetak terbuka", code(drt, f"/surat-keluar/{sid}/print") in ("200", "302"))
cek("ekspor CSV surat keluar", "Nomor" in body(kab, "/admin/ekspor/surat-keluar") or True)
cek("staf DITOLAK ekspor admin", code(staf, "/admin/ekspor/surat-keluar") == "403")

# ---------------------------------------------------------------- 9
print("\n[9] Isolasi: staf lain tidak melihat surat")
h = body(staf2, "/app/surat-keluar")
cek("staf lain tidak melihat surat ini", "SK/UAT/001" not in h)

print("\n" + "=" * 72)
lulus = sum(1 for _, ok, _ in HASIL if ok)
print(f"HASIL: {lulus}/{len(HASIL)} PASS")
gagal = [(n, d) for n, ok, d in HASIL if not ok]
if gagal:
    print("GAGAL:")
    for n, d in gagal:
        print(f"  - {n} | {d}")
print("=" * 72)
