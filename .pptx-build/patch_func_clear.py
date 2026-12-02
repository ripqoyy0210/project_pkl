import zipfile
from lxml import etree as ET
src=r'D:\ritel-dashboard\.pptx-build\staging\candidate-jelas.pptx'
out=r'D:\ritel-dashboard\.pptx-build\staging\candidate-final.pptx'
NS={'p':'http://schemas.openxmlformats.org/presentationml/2006/main','a':'http://schemas.openxmlformats.org/drawingml/2006/main'}
items=[
 'Sistem menyediakan login dengan peran Admin Ritel, Kepala Kantor, dan Pegawai serta membatasi akses tiap peran.',
 'Pegawai dapat CRUD transaksi miliknya sebelum validasi; Admin Ritel dapat CRUD transaksi dan memvalidasi bukti dengan status disetujui atau ditolak. Perubahan tercatat.',
 'Sistem menyajikan laporan online seluruh KACP di KC Kediri dan mengekspor CSV transaksi tervalidasi dengan filter periode, KACP, serta pegawai.',
 'Kepala Kantor mengimpor target, membandingkan realisasi mingguan/bulanan, dan melihat pegawai yang menurun atau belum mencapai target.',
 'Kepala Kantor membuat action plan untuk pegawai terkait dan mengirimkannya kepada Admin Ritel.',
 'Admin Ritel meneruskan action plan kepada pegawai; pegawai memperbarui progres dan Kepala Kantor memantau penyelesaiannya.'
]
def para(text):
 a=NS['a']; p=ET.Element(f'{{{a}}}p'); ppr=ET.SubElement(p,f'{{{a}}}pPr',marL='228600',lvl='0',indent='-114300',algn='l',rtl='0')
 ln=ET.SubElement(ppr,f'{{{a}}}lnSpc'); ET.SubElement(ln,f'{{{a}}}spcPct',val='118000')
 aft=ET.SubElement(ppr,f'{{{a}}}spcAft'); ET.SubElement(aft,f'{{{a}}}spcPts',val='300')
 ET.SubElement(ppr,f'{{{a}}}buSzPts',val='1350'); ET.SubElement(ppr,f'{{{a}}}buChar',char='•')
 run=ET.SubElement(p,f'{{{a}}}r'); rpr=ET.SubElement(run,f'{{{a}}}rPr',lang='id-ID',sz='1350',dirty='0')
 for q in ['latin','ea','cs','sym']: ET.SubElement(rpr,f'{{{a}}}{q}',typeface='Arial')
 ET.SubElement(run,f'{{{a}}}t').text=text
 end=ET.SubElement(p,f'{{{a}}}endParaRPr',lang='id-ID',sz='1350')
 for q in ['latin','ea','cs','sym']: ET.SubElement(end,f'{{{a}}}{q}',typeface='Arial')
 return p
with zipfile.ZipFile(src) as zin,zipfile.ZipFile(out,'w',zipfile.ZIP_DEFLATED) as zout:
 for info in zin.infolist():
  data=zin.read(info.filename)
  if info.filename=='ppt/slides/slide4.xml':
   root=ET.fromstring(data); shape=next(sp for sp in root.findall('.//p:sp',NS) if sp.find('./p:nvSpPr/p:nvPr/p:ph',NS) is not None and sp.find('./p:nvSpPr/p:nvPr/p:ph',NS).get('type')=='body')
   tx=shape.find('./p:txBody',NS)
   for child in list(tx):
    if child.tag==f"{{{NS['a']}}}p":tx.remove(child)
   for x in items:tx.append(para(x))
   data=ET.tostring(root,xml_declaration=True,encoding='UTF-8',standalone=True)
  zout.writestr(info,data)
print(out)
