import zipfile
from lxml import etree as ET
src=r'D:\ritel-dashboard\output\Permasalahan_Pemecahan_Masalah_Dashboard_Ritel_Revisi.pptx'
out=r'D:\ritel-dashboard\.pptx-build\staging\candidate-jelas.pptx'
NS={'p':'http://schemas.openxmlformats.org/presentationml/2006/main','a':'http://schemas.openxmlformats.org/drawingml/2006/main'}
content={
 2:[
  'Transaksi masih dimasukkan melalui impor file; web belum menyediakan input transaksi beserta bukti dan validasi Admin Ritel.',
  'Data dashboard terkadang tidak sinkron dengan Excel sehingga hasil transaksi sulit dicocokkan dan ditelusuri.',
  'Belum tersedia login dan hak akses terpisah untuk Admin Ritel, Kepala Kantor, dan Pegawai.',
  'Belum ada ekspor CSV khusus transaksi tervalidasi untuk audit mingguan atau bulanan Kepala Kantor.',
  'Target dan tindak lanjut belum terhubung: belum ada alur action plan dari Kepala Kantor melalui Admin Ritel kepada pegawai.'
 ],
 3:[
  'Pegawai mencatat transaksi dan mengunggah bukti; Admin Ritel memeriksa lalu menyetujui atau menolak dengan alasan.',
  'Gunakan data terpusat; tandai status validasi dan masukkan hanya transaksi yang disetujui ke laporan resmi.',
  'Sediakan laporan online dan ekspor CSV terverifikasi, dengan filter periode dan KACP untuk audit mingguan/bulanan.',
  'Terapkan login tiga peran serta CRUD berbatas hak akses; catat perubahan dan gunakan pembatalan tercatat untuk data yang sudah disetujui.',
  'Kepala Kantor mengimpor target dan membandingkan realisasi; action plan dikirim ke Admin Ritel untuk diteruskan kepada pegawai yang perlu tindak lanjut.'
 ],
 4:[
  'Sistem menyediakan login dengan peran Admin Ritel, Kepala Kantor, dan Pegawai serta membatasi akses tiap peran.',
  'Pegawai dapat membuat transaksi, melampirkan bukti, melihat dan memperbarui transaksi miliknya yang belum divalidasi.',
  'Admin Ritel dapat mengelola transaksi dan menyetujui atau menolak bukti dengan alasan; transaksi tervalidasi tidak dihapus permanen tanpa jejak.',
  'Sistem menyajikan laporan online seluruh KACP di KC Kediri, memfilter periode/KACP/pegawai, dan mengekspor CSV hanya untuk transaksi tervalidasi.',
  'Kepala Kantor dapat mengimpor target dan membandingkan realisasi per pegawai untuk periode mingguan maupun bulanan.',
  'Kepala Kantor membuat action plan untuk pegawai yang menurun atau belum mencapai target dan mengirimkannya kepada Admin Ritel.',
  'Admin Ritel meneruskan action plan kepada pegawai terkait; pegawai memperbarui progres dan Kepala Kantor memantau penyelesaiannya.'
 ],
 5:[
  'Keamanan: autentikasi, hak akses berbasis peran, dan pembatasan data sesuai tanggung jawab pengguna.',
  'Integritas: setiap transaksi memiliki identitas, periode, KACP, pegawai, bukti, dan status validasi yang jelas.',
  'Auditabilitas: catat pengguna dan waktu untuk input, perubahan, validasi, ekspor, impor target, serta action plan.',
  'Konsistensi: cocokkan impor target/Excel dengan periode dan KACP; cegah duplikasi serta tandai selisih sebelum data dipakai.',
  'Keterkinian: laporan online dan CSV menampilkan waktu pembaruan serta hanya memakai transaksi yang sudah disetujui.',
  'Keandalan: sediakan pencadangan dan pemulihan data; kegagalan impor tidak boleh menghapus data yang sudah tersimpan.'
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
