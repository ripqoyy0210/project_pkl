import fs from 'node:fs/promises';
import {FileBlob,PresentationFile} from '@oai/artifact-tool';
const p=await PresentationFile.importPptx(await FileBlob.load('D:/ritel-dashboard/output/Pengembangan_Ritel_KC_Kediri_Final.pptx'));
for(let i=0;i<p.slides.items.length;i++){
 const b=await p.export({slide:p.slides.items[i],format:'png',scale:1});
 await fs.writeFile(`.pptx-build/final-${i+1}.png`,new Uint8Array(await b.arrayBuffer()));
}
console.log((await p.inspect({kind:'slide,textbox',maxChars:10000})).ndjson);




