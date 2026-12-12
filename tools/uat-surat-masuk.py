"""
UAT Surat Masuk — alur nyata Sekretaris -> Pimpinan -> Unit Pelaksana.
Menjalankan HTTP nyata terhadap server lokal, mencetak hasil tiap langkah.
"""
import subprocess, os, re, json, sqlite3

U = "http://127.0.0.1:8020"
TMP = os.environ.get("LOCALAPPDATA") + "/Temp"
DB = "D:/Projects/carik2/database/database.sqlite"
HASIL = []

def cek(nama, kondisi, detail=""):
    HASIL.append((nama, bool(kondisi), detail))
    print(("  PASS  " if kondisi else "  FAIL  ") + nama + ((" | " + detail) if detail else ""))

def curl(args, out=None):
    cmd = ["curl", "-s", "--max-time", "40"] + args
    r = subprocess.run(cmd, capture_output=True, text=True, errors="ignore")
    return r.stdout

def login(user):
    jar = TMP + f"/uat_{user}.jar"
    if os.path.exists(jar): os.remove(jar)
    html = curl(["-c", jar, U + "/login"])
    m = re.search(r'name="_token" value="([^"]+)"', html)
    tok = m.group(1) if m else ""
    curl(["-b", jar, "-c", jar, "-o", "/dev/null", "-X", "POST", U + "/login",
          "-d", f"_token={tok}&username={user}&password=password"])
    return jar

def token(jar, path):
    html = curl(["-b", jar, U + path])
    m = re.search(r'name="csrf-token" content="([^"]+)"', html)
    return m.group(1) if m else ""

def code(jar, path):
    r = subprocess.run(["curl","-s","-o","/dev/null","-w","%{http_code}","-b",jar,
                        "--max-time","40", U + path], capture_output=True, text=True)
    return r.stdout.strip()

def body(jar, path):
    return curl(["-b", jar, U + path])

def db():
    return sqlite3.connect(DB)

print("=" * 70)
print("UAT SURAT MASUK — alur Sekretaris -> Pimpinan -> Unit Pelaksana")
print("=" * 70)

sek = login("sekretaris")
drt = login("dirut")
stf = login("staf1")

# ---------------------------------------------------------------- 1. akses
print("\n[1] Akses & otorisasi")
cek("sekretaris buka /app/surat-masuk", code(sek, "/app/surat-masuk") == "200")
cek("pimpinan buka /app/surat-masuk", code(drt, "/app/surat-masuk") == "200")
cek("staf buka /app/surat-masuk", code(stf, "/app/surat-masuk") == "200")
# sekretaris sudah dilebur ke peran admin: memang boleh membuka panel admin
cek("sekretaris boleh panel admin (peran admin)", code(sek, "/admin/surat-masuk") == "200")
cek("staf DITOLAK di /admin/surat-masuk", code(stf, "/admin/surat-masuk") == "403")

# ---------------------------------------------------------------- 2. form
print("\n[2] Form tambah")
form = body(sek, "/app/surat-masuk/create")
cek("form terbuka", "Simpan" in form or "Tambah" in form)
for f in ["nomor_surat", "pengirim", "perihal", "sifat", "file"]:
    cek(f"field '{f}' ada di form", f'name="{f}"' in form)

# ---------------------------------------------------------------- 3. validasi kosong
print("\n[3] Validasi: kirim form kosong")
tok = token(sek, "/app/surat-masuk/create")
r = subprocess.run(["curl","-s","-o","/dev/null","-w","%{http_code}","-b",sek,"-c",sek,
                    "--max-time","40","-X","POST", U + "/app/surat-masuk",
                    "-d", f"_token={tok}&nomor_surat=&pengirim=&perihal=&sifat="],
                   capture_output=True, text=True)
cek("form kosong ditolak (redirect balik 302)", r.stdout.strip() == "302", f"HTTP {r.stdout.strip()}")
html = curl(["-b", sek, U + "/app/surat-masuk/create"])
cek("pesan error required tampil", "wajib" in html.lower() or "required" in html.lower())

# ---------------------------------------------------------------- 4. file tidak valid
print("\n[4] Validasi: lampiran bukan PDF")
bad = TMP + "/bukan.pdf"
open(bad, "w").write("ini bukan pdf")
tok = token(sek, "/app/surat-masuk/create")
r = subprocess.run(["curl","-s","-o","/dev/null","-w","%{http_code}","-b",sek,"-c",sek,
                    "--max-time","40","-X","POST", U + "/app/surat-masuk",
                    "-F", f"_token={tok}", "-F", "nomor_surat=UAT/BAD/001",
                    "-F", "pengirim=Uji", "-F", "perihal=Uji file",
                    "-F", "sifat=Biasa", "-F", "tanggal_surat=2026-12-12",
                    "-F", f"file=@{bad};type=application/pdf"],
                   capture_output=True, text=True)
with db() as con:
    ada = con.execute("select count(*) from surat_masuks where nomor_surat='UAT/BAD/001'").fetchone()[0]
cek("file PDF palsu ditolak", r.stdout.strip() == "302" and ada == 0, f"HTTP {r.stdout.strip()}, tersimpan={ada}")

# ---------------------------------------------------------------- 5. simpan valid
print("\n[5] Sekretaris mencatat surat masuk + lampiran PDF asli")
pdf = TMP + "/surat-uat.pdf"
open(pdf, "wb").write(b"%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n")
tok = token(sek, "/app/surat-masuk/create")
r = subprocess.run(["curl","-s","-o","/dev/null","-w","%{http_code}","-b",sek,"-c",sek,
                    "--max-time","40","-X","POST", U + "/app/surat-masuk",
                    "-F", f"_token={tok}",
                    "-F", "nomor_surat=UAT/001/2026",
                    "-F", "tanggal_surat=2026-12-12",
                    "-F", "pengirim=Dinas Pendidikan Provinsi",
                    "-F", "perihal=Undangan Rapat Koordinasi",
                    "-F", "sifat=Segera",
                    "-F", "isi_ringkas=Rapat koordinasi tahunan",
                    "-F", f"file=@{pdf};type=application/pdf"],
                   capture_output=True, text=True)
cek("simpan surat berhasil (302)", r.stdout.strip() == "302", f"HTTP {r.stdout.strip()}")

with db() as con:
    row = con.execute("""select id, nomor_surat, nomor_agenda, tanggal_diterima, file_path, created_by,
                                status_surat_id
                         from surat_masuks where nomor_surat='UAT/001/2026'""").fetchone()
cek("record tersimpan", row is not None)
if row:
    sid, nomor, agenda, diterima, fpath, dibuat_oleh, tahap = row
    cek("nomor_agenda terisi otomatis", bool(agenda), f"agenda={agenda}")
    cek("tanggal_diterima terisi otomatis", bool(diterima), f"diterima={diterima}")
    cek("file_path tersimpan", bool(fpath), f"path={fpath}")
    cek("created_by terisi", dibuat_oleh is not None, f"user={dibuat_oleh}")
    cek("tahap awal terisi", tahap is not None, f"status_surat_id={tahap}")
else:
    sid = None
print(f"   -> surat_masuk id={sid}")

# ---------------------------------------------------------------- 6. pencarian
print("\n[6] Pencarian")
cari = body(sek, "/app/surat-masuk?q=UAT/001")
cek("pencarian menemukan surat", "UAT/001/2026" in cari)
cari2 = body(sek, "/app/surat-masuk?q=tidakadayangcocok")
cek("pencarian kosong menampilkan empty state", "Belum ada data" in cari2)

# ---------------------------------------------------------------- 7. pimpinan ACC
print("\n[7] Pimpinan memproses tahap (ACC)")
if sid:
    with db() as con:
        tahap_awal = con.execute("select status_surat_id from surat_masuks where id=?", (sid,)).fetchone()[0]
    halaman = body(sek, f"/app/surat-masuk/{sid}")
    cek("halaman detail terbuka", "Surat Masuk" in halaman or "perihal" in halaman.lower())

    # Pimpinan (kabag) menyetujui: pakai akun kabag lewat HTTP
    # Surat masuk dicatat sekretaris (pintu direksi). Menurut bagan, penyetuju
    # berikutnya adalah DIREKTUR — bukan kepala bagian.
    drt = login("dirut")
    with db() as con:
        uid_drt = con.execute("select id from users where username='dirut'").fetchone()[0]
        con.execute("update surat_masuks set tujuan_user_id=? where id=?", (uid_drt, sid))
        con.commit()
    tok = token(drt, f"/app/surat-masuk/{sid}")
    r = subprocess.run(["curl","-s","-o","/dev/null","-w","%{http_code}","-b",drt,"-c",drt,
                        "--max-time","40","-X","POST", U + f"/app/acc/surat-masuk/{sid}",
                        "-d", f"_token={tok}"], capture_output=True, text=True)
    with db() as con:
        tahap_baru = con.execute("select status_surat_id from surat_masuks where id=?", (sid,)).fetchone()[0]
    cek("ACC memajukan tahap", tahap_baru != tahap_awal, f"{tahap_awal} -> {tahap_baru} (HTTP {r.stdout.strip()})")

    # staf tidak boleh meng-ACC surat yang bukan di mejanya
    staf2 = login("staf2")
    tok2 = token(staf2, "/app/surat-masuk")
    r2 = subprocess.run(["curl","-s","-o","/dev/null","-w","%{http_code}","-b",staf2,"-c",staf2,
                         "--max-time","40","-X","POST", U + f"/app/acc/surat-masuk/{sid}",
                         "-d", f"_token={tok2}"], capture_output=True, text=True)
    with db() as con:
        tahap_akhir = con.execute("select status_surat_id from surat_masuks where id=?", (sid,)).fetchone()[0]
    cek("staf lain TIDAK bisa memajukan tahap", tahap_akhir == tahap_baru,
        f"tahap tetap {tahap_akhir}, HTTP {r2.stdout.strip()}")

# ---------------------------------------------------------------- 8. ekspor CSV
print("\n[8] Ekspor CSV")
csv = body(sek, "/app/ekspor/surat-masuk")
cek("CSV berisi header", "Nomor,Tanggal,Pengirim" in csv or "Nomor" in csv.split("\n")[0])
cek("CSV memuat surat UAT", "UAT/001/2026" in csv)
cek("staf DITOLAK ekspor admin", code(stf, "/admin/ekspor/surat-masuk") == "403")

# ---------------------------------------------------------------- 9. isolasi antar-user
print("\n[9] Isolasi data antar pengguna")
mine = body(stf, "/app/surat-masuk")
cek("staf tidak melihat surat sekretaris (bukan tujuannya)",
    "UAT/001/2026" not in mine, "surat muncul di daftar staf")

# ---------------------------------------------------------------- ringkasan
print("\n" + "=" * 70)
lulus = sum(1 for _, ok, _ in HASIL if ok)
gagal = [(n, d) for n, ok, d in HASIL if not ok]
print(f"HASIL: {lulus}/{len(HASIL)} PASS")
if gagal:
    print("GAGAL:")
    for n, d in gagal:
        print(f"  - {n} | {d}")
print("=" * 70)
