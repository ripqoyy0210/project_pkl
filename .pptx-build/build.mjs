import fs from 'node:fs/promises';
import path from 'node:path';
import { createHash } from 'node:crypto';
import { FileBlob, PresentationFile } from '@oai/artifact-tool';

const workspaceDir = 'D:/ritel-dashboard';
const skillDir = 'C:/Users/HP/.codex/plugins/cache/openai-primary-runtime/presentations/26.1015.12040/skills/presentations';
const sourceTemplatePath = 'C:/Users/HP/Downloads/2026.TEMPLATE UJIAN KELAYAKAN D-III MI PSDKU 2026.pptx';
const finalPath = path.join(workspaceDir, 'output/Permasalahan_Pemecahan_Masalah_Dashboard_Ritel.pptx');
const stagingDir = path.join(workspaceDir, '.pptx-build/staging');
await fs.mkdir(stagingDir, {recursive:true}); await fs.mkdir(path.dirname(finalPath), {recursive:true});
const presentation = await PresentationFile.importPptx(await FileBlob.load(sourceTemplatePath));

const entries = [
 ['sh/lkz6xcvi', [
  '• Data transaksi disiapkan dalam file terpisah; format sumber yang berbeda menyulitkan konsolidasi.',
  '• Panduan menyebut unggah XLSX, tetapi endpoint transaksi saat ini hanya menerima CSV.',
  '• Impor bergantung pada kecocokan header dan pola baris; data yang tidak dikenali dapat terlewat.',
  '• TARGET, REKAP 1–7, dan REKAP 8 diunggah melalui proses terpisah sehingga versi perlu diselaraskan.',
  '• Route belum memakai autentikasi; endpoint reset transaksi dapat menghapus seluruh data transaksi.'
 ].join('\n\n')],
 ['sh/14n6pcr2', [
  '1. Standarkan format dan sediakan contoh berkas untuk transaksi, TARGET, REKAP, dan REKAP 8.',
  '2. Validasi kolom wajib, tanggal, angka, serta duplikasi sebelum data disimpan.',
  '3. Tampilkan pratinjau impor, jumlah baris diterima/ditolak, dan alasan kesalahan yang bisa diunduh.',
  '4. Catat nama file, waktu, pengguna, dan hasil setiap impor agar perubahan dapat ditelusuri.',
  '5. Lindungi fitur impor dan reset dengan login, hak akses, konfirmasi, serta pencadangan data.',
  'Alur: berkas sumber → validasi → impor tercatat → dashboard dan laporan terfilter.'
 ].join('\n\n')],
 ['sh/jip83ipk', [
  '• Pengguna masuk dan memperoleh hak akses sesuai peran.',
  '• Pengguna mengunggah transaksi, TARGET, REKAP 1–7, dan REKAP 8 sesuai format yang didukung.',
  '• Sistem memeriksa format, header, data wajib, tanggal, nilai, dan duplikasi; pengguna melihat pratinjau sebelum impor.',
  '• Sistem menyimpan data valid dan menyediakan laporan baris yang ditolak beserta penyebabnya.',
  '• Dashboard menampilkan ringkasan transaksi, omzet, target, pencapaian, tren waktu, channel, dan mitra.',
  '• Pengguna memfilter laporan menurut periode dan channel; admin melihat riwayat impor dan melakukan reset dengan konfirmasi.'
 ].join('\n\n')],
 ['sh/bmxkbm1c', [
  '• Keamanan: autentikasi, pembatasan hak akses, validasi berkas, dan pencatatan aktivitas.',
  '• Integritas: impor atomik, deteksi duplikasi, pemeriksaan hasil, serta pemulihan dari cadangan.',
  '• Kinerja: pemrosesan bertahap untuk berkas besar dan waktu muat dashboard yang terukur.',
  '• Kemudahan penggunaan: tampilan responsif, istilah konsisten, dan pesan sukses/gagal yang jelas.',
  '• Keandalan: kesalahan impor tidak menghapus data lama; proses gagal dapat diulang dengan aman.',
  '• Portabilitas dan pemeliharaan: konfigurasi terdokumentasi, format impor baku, dan prosedur backup/restore.'
 ].join('\n\n')],
];
for (const [id, text] of entries) presentation.resolve(id).text = text;

const candidatePath = path.join(stagingDir, 'candidate.pptx');
await (await PresentationFile.exportPptx(presentation)).save(candidatePath);
for (let i=0; i<presentation.slides.items.length; i++) {
 const blob = await presentation.export({slide:presentation.slides.items[i],format:'png',scale:1});
 await fs.writeFile(path.join(stagingDir,`slide-${i+1}.png`),new Uint8Array(await blob.arrayBuffer()));
}
const { finalizePresentation } = await import(new URL('./container_tools/artifact_tool_utils.mjs', `file:///${skillDir.replaceAll('\\','/')}/`).href);
const sha256 = createHash('sha256').update(await fs.readFile(sourceTemplatePath)).digest('hex');
const result = await finalizePresentation({
 workspaceDir, candidatePath, finalPath,
 pythonExecutable: 'C:/Users/HP/.cache/codex-runtimes/codex-primary-runtime/dependencies/python/python.exe',
 integrityValidatorPath: path.join(skillDir,'container_tools/inspect_presentation_package_integrity.py'),
 layoutValidatorPath: path.join(skillDir,'container_tools/inspect_presentation_layout_geometry.py'),
 layoutArgs: ['--expected-slide-size-emu','9144000,5143500','--validate-bullet-geometry','--validate-heading-fit'],
 explicitTotalSlideCount: 5,
 sourceTemplatePath, requiredTemplateReferenceSlides:[1,2,3,4,5], minimumTemplateCoverageRatio:1,
 requireExactTemplateDimensions:true, requireTemplatePlaceholderGeometry:true,
 fontPolicy:{basis:'reference',families:['Arial','Times New Roman','Barlow Light'],referencePath:sourceTemplatePath,referenceSha256:sha256},
 verifyArtifactToolImport:true,
 receiptPath:path.join(stagingDir,'validation.json'),
});
console.log(JSON.stringify(result,null,2));
