import {readFileSync,writeFileSync} from 'node:fs'
const read = path => readFileSync(path,'utf8')
const keys = ['Bağlantı yok','Envanterinizi görüntülemek için internete bağlanın.','Yeniden dene']
const catalog = {}
for(const code of ['tr','en','de']){
  const translations = JSON.parse(read('lang/'+code+'.json'))
  catalog[code] = keys.map(key=>translations[key].replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;'))
}
const worker = read('resources/sw.template.js').replace('OFFLINE_CATALOG',()=>JSON.stringify(catalog))
writeFileSync('public/sw.js',worker)
