import copy, zipfile
from lxml import etree as ET
src=r'C:\Users\HP\Downloads\2026.TEMPLATE UJIAN KELAYAKAN D-III MI PSDKU 2026.pptx'
out=r'D:\ritel-dashboard\.pptx-build\staging\candidate.pptx'
NS={'p':'http://schemas.openxmlformats.org/presentationml/2006/main','a':'http://schemas.openxmlformats.org/drawingml/2006/main'}
content={
 2:['Data transaksi disiapkan dalam file terpisah; perbedaan format sumber menyulitkan konsolidasi.','Panduan menyebut unggah XLSX, tetapi endpoint transaksi saat ini hanya menerima CSV.','Impor bergantung pada kecocokan header dan pola baris; data yang tidak dikenali dapat terlewat.','TARGET, REKAP 1 sampai 7, dan REKAP 8 diunggah melalui proses terpisah sehingga versi data perlu diselaraskan.','Route belum memakai autentikasi; endpoint reset transaksi dapat menghapus seluruh data transaksi.'],
 3:['Standarkan format dan sediakan contoh berkas untuk transaksi, TARGET, REKAP, dan REKAP 8.','Validasi kolom wajib, tanggal, angka, serta duplikasi sebelum data disimpan.','Tampilkan pratinjau, jumlah baris diterima/ditolak, dan alasan kesalahan yang dapat diunduh.','Catat nama file, waktu, pengguna, dan hasil setiap impor agar perubahan dapat ditelusuri.','Lindungi fitur impor dan reset dengan login, hak akses, konfirmasi, serta pencadangan data.'],
 4:['Pengguna masuk dan memperoleh hak akses sesuai peran.','Pengguna mengunggah transaksi, TARGET, REKAP 1 sampai 7, dan REKAP 8 sesuai format yang didukung.','Sistem memeriksa format, header, data wajib, tanggal, nilai, dan duplikasi sebelum impor.','Sistem menampilkan pratinjau dan laporan baris yang ditolak beserta penyebabnya.','Dashboard menampilkan ringkasan transaksi, omzet, target, pencapaian, tren waktu, channel, dan mitra.','Pengguna memfilter laporan menurut periode dan channel; admin melihat riwayat impor dan mereset data dengan konfirmasi.'],
 5:['Keamanan: autentikasi, pembatasan hak akses, validasi berkas, dan pencatatan aktivitas.','Integritas: impor atomik, deteksi duplikasi, pemeriksaan hasil, serta pemulihan dari cadangan.','Kinerja: pemrosesan bertahap untuk berkas besar dan waktu muat dashboard yang terukur.','Kemudahan penggunaan: tampilan responsif, istilah konsisten, serta pesan sukses dan gagal yang jelas.','Keandalan: impor yang gagal tidak menghapus data lama dan dapat diulang dengan aman.','Pemeliharaan: format impor, konfigurasi, serta prosedur backup dan restore terdokumentasi.']}

def para(text,numbered=False):
 a=NS['a']; p=ET.Element(f'{{{a}}}p'); ppr=ET.SubElement(p,f'{{{a}}}pPr',marL='342900' if numbered else '228600',lvl='0',indent='-228600' if numbered else '-114300',algn='l',rtl='0')
 ln=ET.SubElement(ppr,f'{{{a}}}lnSpc'); ET.SubElement(ln,f'{{{a}}}spcPct',val='118000')
 bef=ET.SubElement(ppr,f'{{{a}}}spcBef'); ET.SubElement(bef,f'{{{a}}}spcPts',val='0')
 aft=ET.SubElement(ppr,f'{{{a}}}spcAft'); ET.SubElement(aft,f'{{{a}}}spcPts',val='300')
 ET.SubElement(ppr,f'{{{a}}}buSzPts',val='1350')
 ET.SubElement(ppr,f'{{{a}}}buAutoNum' if numbered else f'{{{a}}}buChar',**({'type':'arabicPeriod'} if numbered else {'char':'•'}))
 run=ET.SubElement(p,f'{{{a}}}r'); rpr=ET.SubElement(run,f'{{{a}}}rPr',lang='id-ID',sz='1350',dirty='0')
 for q in ['latin','ea','cs','sym']: ET.SubElement(rpr,f'{{{a}}}{q}',typeface='Arial')
 ET.SubElement(run,f'{{{a}}}t').text=text
 end=ET.SubElement(p,f'{{{a}}}endParaRPr',lang='id-ID',sz='1350')
 for q in ['latin','ea','cs','sym']: ET.SubElement(end,f'{{{a}}}{q}',typeface='Arial')
 return p
with zipfile.ZipFile(src) as zin, zipfile.ZipFile(out,'w',zipfile.ZIP_DEFLATED) as zout:
 for info in zin.infolist():
  data=zin.read(info.filename)
  if info.filename in [f'ppt/slides/slide{i}.xml' for i in content]:
   root=ET.fromstring(data); shape=next(sp for sp in root.findall('.//p:sp',NS) if sp.find('./p:nvSpPr/p:nvPr/p:ph',NS) is not None and sp.find('./p:nvSpPr/p:nvPr/p:ph',NS).get('type')=='body')
   tx=shape.find('./p:txBody',NS)
   for child in list(tx):
    if child.tag==f"{{{NS['a']}}}p": tx.remove(child)
   slide=int(info.filename.split('slide')[-1].split('.')[0]);
   for t in content[slide]: tx.append(para(t,numbered=(slide==3)))
   data=ET.tostring(root,xml_declaration=True,encoding='UTF-8',standalone=True)
  zout.writestr(info,data)
print(out)

