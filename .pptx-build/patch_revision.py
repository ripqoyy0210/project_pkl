import zipfile
from lxml import etree as ET
src=r'D:\ritel-dashboard\output\Permasalahan_Pemecahan_Masalah_Dashboard_Ritel_Terverifikasi.pptx'
out=r'D:\ritel-dashboard\.pptx-build\staging\candidate-revisi.pptx'
NS={'p':'http://schemas.openxmlformats.org/presentationml/2006/main','a':'http://schemas.openxmlformats.org/drawingml/2006/main'}
content={
 2:[
  'Data transaksi pada dashboard terkadang tidak sinkron dengan data di Excel sehingga hasil kinerja sulit diverifikasi.',
  'Pelaporan perlu mencakup seluruh KACP di KC Kediri dalam satu sistem yang terpusat dan konsisten.',
  'Belum tersedia login dengan hak akses berbeda untuk Admin Ritel, Kepala Kantor, dan Pegawai.',
  'Perubahan data masih bergantung pada proses impor; fitur CRUD untuk Admin Ritel dan Pegawai belum tersedia.',
  'Belum ada mekanisme action plan untuk menindaklanjuti pegawai yang melakukan transaksi di bawah target.'
 ],
 3:[
  'Sinkronkan data Excel melalui validasi kolom, periode, KACP, dan nilai; tampilkan selisih sebelum data disimpan.',
  'Satukan laporan seluruh KACP di KC Kediri dengan filter periode, KACP, pegawai, dan pencapaian target.',
  'Sediakan login berbasis tiga peran: Admin Ritel, Kepala Kantor, dan Pegawai.',
  'Berikan fungsi CRUD kepada Admin Ritel dan Pegawai, disertai riwayat perubahan data.',
  'Tampilkan pegawai yang belum mencapai target; Kepala Kantor membuat dan menugaskan action plan, lalu Pegawai melihat serta memperbarui progresnya.'
 ],
 4:[
  'Sistem menyediakan login dan membatasi menu serta tindakan sesuai peran pengguna.',
  'Sistem mengelola data dan menyajikan pelaporan untuk seluruh KACP di wilayah KC Kediri.',
  'Sistem mengimpor atau memperbarui data Excel, memvalidasi kolom dan periode, serta menampilkan data yang tidak cocok sebelum disimpan.',
  'Admin Ritel dan Pegawai dapat menambah, melihat, mengubah, serta menghapus data sesuai hak akses; setiap perubahan tercatat.',
  'Kepala Kantor dapat melihat realisasi dibanding target dan mengidentifikasi pegawai yang belum mencapai target.',
  'Kepala Kantor dapat membuat action plan, menetapkan pegawai dan tenggat, serta memantau status penyelesaian.',
  'Pegawai dapat melihat action plan yang ditugaskan dan memperbarui progres atau hasil tindak lanjut.'
 ],
 5:[
  'Keamanan: autentikasi dan kontrol akses yang konsisten untuk Admin Ritel, Kepala Kantor, dan Pegawai.',
  'Konsistensi data: validasi impor Excel, identifikasi duplikasi, dan pemeriksaan selisih menurut periode serta KACP.',
  'Auditabilitas: catat pengguna, waktu, dan perubahan pada data transaksi maupun action plan.',
  'Kinerja: laporan seluruh KACP dapat difilter menurut periode, KACP, pegawai, dan status pencapaian.',
  'Kemudahan penggunaan: tampilan responsif dengan alur kerja dan status yang jelas untuk setiap peran.',
  'Keandalan: sediakan pencadangan dan pemulihan data serta penanganan yang aman saat impor gagal.'
 ]
}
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
with zipfile.ZipFile(src) as zin,zipfile.ZipFile(out,'w',zipfile.ZIP_DEFLATED) as zout:
 for info in zin.infolist():
  data=zin.read(info.filename)
  if info.filename in [f'ppt/slides/slide{i}.xml' for i in content]:
   root=ET.fromstring(data); shape=next(sp for sp in root.findall('.//p:sp',NS) if sp.find('./p:nvSpPr/p:nvPr/p:ph',NS) is not None and sp.find('./p:nvSpPr/p:nvPr/p:ph',NS).get('type')=='body')
   tx=shape.find('./p:txBody',NS)
   for child in list(tx):
    if child.tag==f"{{{NS['a']}}}p": tx.remove(child)
   slide=int(info.filename.split('slide')[-1].split('.')[0])
   for item in content[slide]: tx.append(para(item,numbered=(slide==3)))
   data=ET.tostring(root,xml_declaration=True,encoding='UTF-8',standalone=True)
  zout.writestr(info,data)
print(out)
