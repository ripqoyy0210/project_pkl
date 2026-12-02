import fs from 'node:fs/promises';
import { FileBlob, PresentationFile } from '@oai/artifact-tool';
const p=await PresentationFile.importPptx(await FileBlob.load('C:/Users/HP/Downloads/2026.TEMPLATE UJIAN KELAYAKAN D-III MI PSDKU 2026.pptx'));
console.log((await p.inspect({kind:'slide,textbox,shape,layout',maxChars:30000})).ndjson);
for(let i=0;i<p.slides.items.length;i++){const b=await p.export({slide:p.slides.items[i],format:'png',scale:1});await fs.writeFile(`.pptx-build/before-${i+1}.png`,new Uint8Array(await b.arrayBuffer()));}
