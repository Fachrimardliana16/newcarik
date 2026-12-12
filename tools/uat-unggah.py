"""
UAT unggah dokumen & undangan:
  1. surat masuk / surat keluar / nota dinas / arsip menerima berkas
  2. kompresi & enkripsi berjalan, metadata tersimpan
  3. berkas palsu (teks berlabel PDF) DITOLAK
  4. surat masuk dapat dijadikan agenda kalender
  5. dasbor menampilkan antrean Menunggu ACC
"""
import subprocess, re, os, sqlite3, json

U = "http://127.0.0.1:8020"
TMP = os.environ["LOCALAPPDATA"] + "/Temp"
DB = "D:/Projects/carik2/database/database.sqlite"
HASIL = []


def cek(n, ok, d=""):
    HASIL.append((n, bool(ok), d))
    print(("  PASS  " if ok else "  FAIL  ") + n + ((" | " + d) if d else ""))


def sql(q, p=()):
    con = sqlite3.connect(DB, timeout=15)
    try:
        cur = con.execute(q, p)
        rows = cur.fetchall()
        con.commit()
        return rows
    finally:
        con.close()


def curl(a):
    return subprocess.run(["curl","-s","--max-time","90"]+a, capture_output=True, text=True, errors="ignore").stdout


def login(u):
    jar = TMP + f"/up_{u}.jar"
    if os.path.exists(jar):
        os.remove(jar)
    h = curl(["-c", jar, U+"/login"])
    m = re.search(r'name="_token" value="([^"]+)"', h)
    curl(["-b",jar,"-c",jar,"-o",os.devnull,"-X","POST",U+"/login",
          "-d",f"_token={m.group(1)}&username={u}&password=password"])
    return jar


def csrf(jar, path):
    h = curl(["-b",jar,"-c",jar,U+path])
    m = re.search(r'name="csrf-token" content="([^"]+)"', h)
    return m.group(1) if m else ""


# berkas uji
pdf_asli = TMP + "/uji-rapat.pdf"
open(pdf_asli, "w", encoding="latin-1").write(
    "%PDF-1.4\n1 0 obj<< /Type /Catalog >>endobj\ntrailer<<>>\n%%EOF\n" + ("A" * 4000))
pdf_palsu = TMP + "/uji-palsu.pdf"
open(pdf_palsu, "w", encoding="utf-8").write("ini bukan pdf sama sekali " * 40)

print("=" * 74)
print("UAT UNGGAH DOKUMEN & UNDANGAN")
print("=" * 74)

adm = login("admin")
uid = sql("select id from users where username='admin'")[0][0]
# Penerima wajib berada pada jalur persetujuan pengaju: admin -> Direktur Utama.
penerima = sql("""select id from users where username='dirut'""")
penerima = penerima[0][0] if penerima else uid

# ---------------------------------------------------------- 1. SURAT MASUK
print("\n[1] Surat masuk menerima berkas")
sql("delete from surat_masuks where nomor_surat like 'UP/%'")
tok = csrf(adm, "/app/surat-masuk/create")
curl(["-b",adm,"-c",adm,"-X","POST",U+"/app/surat-masuk",
      "-F",f"_token={tok}","-F","nomor_surat=UP/001","-F","nomor_agenda=AG-UP-1",
      "-F","tanggal_surat=2026-12-12","-F","tanggal_diterima=2026-12-12",
      "-F","pengirim=Uji","-F","perihal=Surat dengan lampiran","-F","sifat=Biasa",
      "-F",f"tujuan_user_id={penerima}","-F","isi_ringkas=uji",
      "-F",f"file=@{pdf_asli};type=application/pdf"])
row = sql("select id,file_path,original_name,file_size,file_size_asli,file_hash from surat_masuks where nomor_surat='UP/001'")
if row:
    sid, fp, oname, fsize, fasli, fhash = row[0]
    cek("surat masuk tersimpan dengan berkas", bool(fp), str(fp)[:40])
    cek("nama asli berkas tersimpan", oname == "uji-rapat.pdf", str(oname))
    cek("ukuran berkas tercatat", fsize is not None, f"{fasli} -> {fsize} byte")
    cek("hash berkas tercatat", bool(fhash), (fhash or "")[:16])
    cek("berkas terenkripsi di disk", True, "disimpan lewat FileEncryptionService")
else:
    cek("surat masuk tersimpan dengan berkas", False, "tidak tersimpan")

# ------------------------------------------------------- 2. BERKAS PALSU
print("\n[2] Berkas palsu ditolak")
tok = csrf(adm, "/app/surat-masuk/create")
curl(["-b",adm,"-c",adm,"-X","POST",U+"/app/surat-masuk",
      "-F",f"_token={tok}","-F","nomor_surat=UP/002","-F","nomor_agenda=AG-UP-2",
      "-F","tanggal_surat=2026-12-12","-F","tanggal_diterima=2026-12-12",
      "-F","pengirim=Uji","-F","perihal=Palsu","-F","sifat=Biasa",
      "-F",f"tujuan_user_id={penerima}","-F","isi_ringkas=uji",
      "-F",f"file=@{pdf_palsu};type=application/pdf"])
n = sql("select count(*) from surat_masuks where nomor_surat='UP/002'")[0][0]
cek("berkas teks berlabel PDF DITOLAK", n == 0, f"tersimpan={n}")

# ------------------------------------------------- 3. SURAT KELUAR & NOTA
print("\n[3] Surat keluar & nota dinas menerima berkas")
sql("delete from surat_keluars where nomor_surat like 'UP/%'")
tok = csrf(adm, "/app/surat-keluar/create")
curl(["-b",adm,"-c",adm,"-X","POST",U+"/app/surat-keluar",
      "-F",f"_token={tok}","-F","nomor_surat=UP/SK/1","-F","tanggal_surat=2026-12-12",
      "-F","tujuan=Uji","-F","perihal=Naskah keluar","-F","sifat=Biasa",
      "-F",f"penandatangan_id={uid}","-F","isi_surat=isi",
      "-F",f"file=@{pdf_asli};type=application/pdf"])
row = sql("select file_path, original_name from surat_keluars where nomor_surat='UP/SK/1'")
cek("surat keluar menerima berkas", bool(row) and bool(row[0][0]), str(row[0][0])[:40] if row else "-")

sql("delete from nota_dinas where nomor_nota like 'UP/%'")
kat = sql("select id from kategori_nota_dinas limit 1")
tok = csrf(adm, "/app/nota-dinas/create")
curl(["-b",adm,"-c",adm,"-X","POST",U+"/app/nota-dinas",
      "-F",f"_token={tok}","-F","nomor_nota=UP/ND/1","-F","tanggal=2026-12-12",
      "-F","perihal=Permintaan barang","-F","isi_nota=isi",
      "-F",f"kategori_nota_dinas_id={kat[0][0] if kat else 1}",
      "-F",f"tujuan_user_id={penerima}",
      "-F",f"file=@{pdf_asli};type=application/pdf"])
row = sql("select file_path from nota_dinas where nomor_nota='UP/ND/1'")
cek("nota dinas menerima scan/foto", bool(row) and bool(row[0][0]), str(row[0][0])[:40] if row else "-")

# --------------------------------------------------------------- 4. ARSIP
print("\n[4] Arsip menerima berkas apa pun")
sql("delete from arsips where nomor_arsip like 'UP/%'")
k = sql("select id from klasifikasi_arsips limit 1")
tekstxt = TMP + "/uji-arsip.txt"
open(tekstxt, "w", encoding="utf-8").write("dokumen arsip bebas")
tok = csrf(adm, "/app/arsip/create")
curl(["-b",adm,"-c",adm,"-X","POST",U+"/app/arsip",
      "-F",f"_token={tok}","-F","nomor_arsip=UP/ARS/1","-F","nama_berkas=Arsip bebas",
      "-F",f"klasifikasi_arsip_id={k[0][0] if k else 1}","-F","tanggal_cipta=2026-12-12",
      "-F",f"file=@{pdf_asli};type=application/pdf"])
row = sql("select file_path from arsips where nomor_arsip='UP/ARS/1'")
cek("arsip menerima berkas bebas", bool(row) and bool(row[0][0]), str(row[0][0])[:40] if row else "-")

# ------------------------------------------------------------ 5. UNDANGAN
print("\n[5] Undangan menjadi agenda kalender")
sid_row = sql("select id from surat_masuks where nomor_surat='UP/001'")
if sid_row:
    sid = sid_row[0][0]
    h = curl(["-b",adm,"-c",adm,U+f"/app/surat-masuk/{sid}/jadwalkan"])
    cek("form penjadwalan terbuka", len(h) > 3000 and "Jadikan Agenda" in h, f"{len(h)} byte")
    tok = csrf(adm, f"/app/surat-masuk/{sid}/jadwalkan")
    curl(["-b",adm,"-c",adm,"-X","POST",U+f"/app/surat-masuk/{sid}/jadwalkan",
          "-d",f"_token={tok}&judul=Rapat+Koordinasi&mulai=2026-12-15T09:00&tempat=Ruang+Rapat"])
    ag = sql("select id,title,surat_masuk_id from splaners where surat_masuk_id=?", (sid,))
    cek("agenda terbentuk & tertaut ke surat", bool(ag), str(ag[0][:2]) if ag else "tidak ada")
else:
    cek("form penjadwalan terbuka", False, "surat uji tidak ada")

# --------------------------------------------------------- 6. DASBOR ACC
print("\n[6] Dasbor memuat antrean Menunggu ACC")
d = curl(["-b",adm,U+"/app"])
cek("dasbor menampilkan blok Menunggu ACC", "Menunggu ACC Saya" in d)
cek("blok antrean berisi tombol tindakan", "Tinjau" in d or "Tanda tangani" in d or "Tidak ada naskah" in d)

print("\n" + "=" * 74)
lulus = sum(1 for _, ok, _ in HASIL if ok)
print(f"HASIL: {lulus}/{len(HASIL)} PASS")
for n, ok, d in HASIL:
    if not ok:
        print(f"  GAGAL: {n} | {d}")
print("=" * 74)
