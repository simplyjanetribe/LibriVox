const fs=require('node:fs'), path=require('node:path'), esbuild=require('esbuild');
const dir=path.resolve(process.argv[2]||'LibriVox','public_html/studio');
const read=file=>fs.readFileSync(path.join(dir,file),'utf8');
const js=['theme','app','player','library','navigation'].map(n=>read(n+'.js')).join('\n;\n');
for(const [loader,source] of [['js',js],['css',read('library.css')]]){
  const result=esbuild.transformSync(source,{loader,minify:true,target:'es2020',charset:'ascii'});
  if(result.warnings.length) throw new Error(JSON.stringify(result.warnings));
  fs.writeFileSync(path.join(dir,'catalog-min.'+loader),result.code);
}
