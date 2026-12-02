import path from 'node:path';
import { createHash } from 'node:crypto';
import fs from 'node:fs/promises';
process.env.RUNTIME_NODE_MODULES='C:/Users/HP/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules';
const workspaceDir='D:/ritel-dashboard';
const skillDir='C:/Users/HP/.codex/plugins/cache/openai-primary-runtime/presentations/26.1015.12040/skills/presentations';
const sourceTemplatePath='C:/Users/HP/Downloads/2026.TEMPLATE UJIAN KELAYAKAN D-III MI PSDKU 2026.pptx';
const candidatePath=path.join(workspaceDir,'.pptx-build/staging/candidate-final.pptx');
const finalPath=path.join(workspaceDir,'output/Pengembangan_Ritel_KC_Kediri_Final.pptx');
const {finalizePresentation}=await import(new URL('./container_tools/artifact_tool_utils.mjs',`file:///${skillDir.replaceAll('\\','/')}/`).href);
const sha256=createHash('sha256').update(await fs.readFile(sourceTemplatePath)).digest('hex');
const result=await finalizePresentation({
 workspaceDir,candidatePath,finalPath,
 pythonExecutable:'C:/Users/HP/.cache/codex-runtimes/codex-primary-runtime/dependencies/python/python.exe',
 integrityValidatorPath:path.join(skillDir,'container_tools/inspect_presentation_package_integrity.py'),
 layoutValidatorPath:path.join(skillDir,'container_tools/inspect_presentation_layout_geometry.py'),
 layoutArgs:['--expected-slide-size-emu','9144000,5143500','--validate-bullet-geometry','--validate-heading-fit'],
 explicitTotalSlideCount:5,
 sourceTemplatePath,requiredTemplateReferenceSlides:[1,2,3,4,5],minimumTemplateCoverageRatio:1,
 requireExactTemplateDimensions:true,requireTemplatePlaceholderGeometry:true,
 fontPolicy:{basis:'reference',families:['Arial','Times New Roman','Barlow Light'],referencePath:sourceTemplatePath,referenceSha256:sha256},
 verifyArtifactToolImport:true,
 receiptPath:path.join(workspaceDir,'.pptx-build/staging/validation-final-clear.json'),
});
console.log(JSON.stringify(result,null,2));








