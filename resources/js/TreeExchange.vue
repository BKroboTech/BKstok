<script setup lang="ts">
import {defaultColor} from './theme'
import FilePicker from "./FilePicker.vue"
import {computed,onMounted,ref,watch} from 'vue'
import {tr} from './locale'
import {api} from './api'
import Fields from './Fields.vue'
import type {Field,Row} from './structure'
type Line=Record<string,string>
const props=defineProps<{endpoint:string,cat:boolean,rows:Row[]}>()
const emit=defineEmits(['cancel','saved'])
const busy=ref(true),error=ref(''),mirror=ref(false),lines=ref<Line[]>([]),original=ref<Line[]>([])
const headers=ref<string[]>([]),revision=ref(''),filename=ref(''),paths=ref(''),parent=ref('')
const fields=ref<Field[]>([])
const active=computed(()=>props.rows.filter(r=>!r.archived))
watch(fields,()=>{if(!filename.value)draft()},{deep:true})
const groups=[
 ['Bilim','Popüler Bilim','Fizik','Kimya','Biyoloji','Astronomi','Matematik'],
 ['Teknik ve Mühendislik','Elektronik','Elektrik','Robotik','Mekanik','Otomasyon'],
 ['Bilgisayar ve Yazılım','Programlama','Yapay Zekâ','Donanım'],
 ['Tıp ve Sağlık','Anatomi','Fizyoloji','Beslenme','Genel Sağlık'],
 ['Edebiyat','Roman','Hikâye','Şiir','Biyografi'],
 ...['Psikoloji','Kişisel Gelişim','Tarih','Felsefe','Sanat ve Tasarım','Eğitim','Çocuk ve Gençlik','Yabancı Dil','Ekonomi ve Finans','Hobi','Ansiklopedi ve Sözlük'].map(n=>[n])
]
function preset(book:boolean){
  const root=tr(book?'Kitaplar':'Elektronik')
  const branches=book?groups:[['Bileşenler','Dirençler','Kondansatörler'],['Sensörler'],['Geliştirme kartları']]
  paths.value=branches.flatMap(([g,...children])=>children.length?children.map(c=>[root,tr(g),tr(c)].join(' / ')):[root,tr(g)].join(' / ')).join('\n')
  const defs=book?[['author','Yazar'],['publisher','Yayınevi'],['isbn','ISBN'],['publication_year','Basım yılı','integer'],['edition','Baskı numarası'],['page_count','Sayfa sayısı','integer'],['language','Dil'],['series','Seri']]:[['part_no','Parça numarası'],['datasheet_url','Veri sayfası','url']]
  fields.value=defs.map(([key,label,type])=>({key,label:tr(label),type:type||'text'}))
  draft()
}
function draft(){
  filename.value='';mirror.value=false;lines.value=[];error.value=''
}
function make(){
  draft()
  try{
    const result:Line[]=[]
    const index=new Map<string,Line>()
    const identity=(p:string,n:string)=>JSON.stringify([p,n.trim().toLowerCase()])
    for(const row of original.value)index.set(identity(row.Parent,row.Name),row)
    for(const path of paths.value.split('\n').filter(x=>x.trim())){
      let up=parent.value
      for(const [depth,name] of path.split('/').map(x=>x.trim()).entries()){
        if(!name||name.length>120||depth>=64)throw Error(tr('Kategori yolunu kontrol edin.'))
        const key=identity(up,name)
        let row=index.get(key)
        if(!row){
          if(result.length>=1000)throw Error(tr('En fazla 1000 satır.'))
          row={Ref:'N'+(result.length+1),Parent:up,Name:name,Position:String(result.length+1),Color:defaultColor(),Icon:'Folder',Tags:'[]',Fields:depth?'[]':JSON.stringify(fields.value),Revision:''}
          index.set(key,row);result.push(row)
        }else if(!depth&&row.Revision&&fields.value.length&&!result.includes(row)){
          const prior:Field[]=JSON.parse(row.Fields)
          const extra=fields.value.filter(f=>!prior.some(x=>x.key===f.key))
          if(extra.length)result.push({...row,Fields:JSON.stringify([...prior,...extra])})
        }
        up=row.Ref
      }
    }
    if(!result.length)throw Error(tr('Eklenecek yeni kayıt yok.'))
    lines.value=result
  }catch(e){error.value=(e as Error).message}
}
onMounted(async()=>{
  try{
    const data=await api(props.endpoint,'POST',{action:'sheet'})
    original.value=data.rows;revision.value=data.revision;headers.value=data.headers
  }catch(e){error.value=(e as Error).message}
  finally{busy.value=false}
})
function download(blob:Blob,extension:string,template=false){
  const a=document.createElement('a')
  a.href=URL.createObjectURL(blob)
  a.download='BKstok-'+(props.cat?'categories':'locations')+(template?'-template':'')+'.'+extension
  a.click();setTimeout(()=>URL.revokeObjectURL(a.href),2000)
}
async function fileRequest(body:FormData){
  const res=await fetch(props.endpoint,{method:'POST',body,cache:'no-store',headers:{Accept:'application/json','X-CSRF-TOKEN':document.querySelector<HTMLElement>('#app')!.dataset.token!}})
  if(!res.ok){
    const msg=await res.json().catch(()=>({}))
    throw Error(tr(msg.errors?.structure?.[0]||msg.errors?.file?.[0]||'Dosya okunamadı.'))
  }
  return res
}
async function excel(template:boolean){
  busy.value=true;error.value=''
  try{
    const data=new FormData()
    data.set('action','sheet');data.set('format','xlsx');data.set('template',template?'1':'0')
    download(await (await fileRequest(data)).blob(),'xlsx',template)
  }catch(e){error.value=(e as Error).message}
  finally{busy.value=false}
}
function json(){
  download(new Blob([JSON.stringify({version:1,resource:props.cat?'categories':'locations',rows:original.value},null,2)],{type:'application/json'}),'json')
}
async function read(e:Event){
  const input=e.target as HTMLInputElement,file=input.files?.[0]
  input.value=''
  if(!file)return
  draft();busy.value=true
  try{
    const bad=tr('Şablon başlıklarını ve satırları kontrol edin.')
    let data:Line[]
    if(file.name.toLowerCase().endsWith('.json')){
      if(file.size>4*1024*1024)throw Error('4 MB')
      const obj=JSON.parse(await file.text())
      if(obj.version!==1||obj.resource!==(props.cat?'categories':'locations'))throw Error(bad)
      data=obj.rows
    }else{
      const form=new FormData()
      form.set('action','parse');form.set('file',file)
      data=await (await fileRequest(form)).json()
    }
    if(!Array.isArray(data)||!data.length||data.length>1000)throw Error(bad)
    for(const row of data){
      if(!row||headers.value.some(k=>!Object.hasOwn(row,k))||Object.keys(row).length!==headers.value.length)throw Error(bad)
      for(const k of headers.value){
        if(!['string','number'].includes(typeof row[k]))throw Error(bad)
        row[k]=String(row[k]).trim()
      }
      row.Position||='0'
      if(props.cat){row.Fields||='[]';row.Tags||='[]';row.Color||=defaultColor();row.Icon||='Folder'}
    }
    filename.value=file.name;lines.value=data
  }catch(e){error.value=(e as Error).message}
  finally{busy.value=false}
}
const before=computed(()=>new Map(original.value.map(r=>[r.Ref,r])))
const signed=computed(()=>lines.value.some(r=>before.value.has(r.Ref)&&r.Revision===revision.value))
const preview=computed(()=>{
  const incoming=new Map(lines.value.map(r=>[r.Ref,r]))
  const changes:{row:Line,action:string,path:string,details:string}[]=[]
  let issue=''
  const path=(row:Line)=>{
    const names=[row.Name]
    let parent=row.Parent
    while(parent){
      const p=incoming.get(parent)||(!mirror.value&&before.value.get(parent))
      if(!p||names.length>=64){issue=tr('Üst kayıt bulunamadı veya döngü var.')+' '+row.Ref;break}
      names.unshift(p.Name);parent=p.Parent
    }
    return names.join(' / ')
  }
  if(incoming.size!==lines.value.length)issue=tr('Ref değerleri benzersiz olmalı.')
  for(const row of lines.value){
    const old=before.value.get(row.Ref)
    if(!props.cat&&row.Box!==(old?.Box||''))issue='Box · '+row.Ref
    if(!row.Name||!/^[A-Za-z][A-Za-z0-9_.-]{0,63}$/.test(row.Ref))issue=tr('Ad ve Ref zorunlu.')+' '+row.Ref
    if((row.Revision||old||/^ID\d+$/i.test(row.Ref))&&(!old||row.Revision!==revision.value))issue=tr('Liste değişti. Yeniden dışa aktarın.')
    const changed=headers.value.filter(k=>k!=='Revision'&&k!=='Ref'&&old?.[k]!==row[k])
    const label=path(row)
    if(changed.length)changes.push({row,path:label,action:old?tr('Güncelle'):tr('Ekle'),details:changed.filter(k=>row[k]||old?.[k]).map(k=>k+' '+(old?old[k]+' → ':'')+row[k]).join(' · ')})
  }
  if(mirror.value)for(const row of original.value)if(!incoming.has(row.Ref))changes.push({row,path:row.Name,action:tr('Arşivle'),details:row.Code||''})
  return {changes,issue}
})
let last='',key=''
async function save(){
  if(busy.value||preview.value.issue||!preview.value.changes.length)return
  const data={action:'sync',revision:revision.value,mirror:mirror.value,items:lines.value}
  const sig=JSON.stringify(data)
  if(last!==sig){last=sig;key=crypto.randomUUID()}
  busy.value=true;error.value=''
  try{
    const res=await api(props.endpoint,'POST',{...data,request_id:key})
    emit('saved',res.changed??preview.value.changes.length)
  }catch(e){error.value=(e as Error).message}
  finally{busy.value=false}
}
</script>
<template>
<div class="exchange">
<button :disabled="busy" @click="emit('cancel')"><span aria-hidden="true">‹</span> {{tr('Listeye dön')}}</button>
<h2>{{cat?tr('Toplu kategori oluştur'):tr('Depolama aktarımı')}}</h2>
<fieldset :disabled="busy||!revision">
  <div class="actions">
    <button @click="excel(true)">{{tr('Excel şablonu indir')}}</button>
    <button :disabled="!original.length" @click="excel(false)">{{tr('Excel dışa aktar')}}</button>
    <button :disabled="!original.length" @click="json">{{tr('JSON dışa aktar')}}</button>
    <label>{{tr('Excel veya JSON yükle')}}<FilePicker kind="table"><input :aria-label="tr('Excel veya JSON yükle')" type="file" accept=".xlsx,.json" @change="read"></FilePicker></label>
  </div>
  <p>{{tr('Ref benzersiz olmalı. Parent üst satırın Ref değeridir. Yeni satırda Revision boş kalır. Mevcut Ref ve Revision değerlerini koruyun.')}}</p>
  <p v-if="!cat">{{tr('Kutu kodu otomatik atanır. Yeni satırda Box boş kalır.')}}</p>
  <template v-if="cat&&!filename">
    <div class="actions"><button @click="preset(true)">{{tr('Kitaplık şablonu')}}</button><button @click="preset(false)">{{tr('Elektronik şablonu')}}</button></div>
    <label>{{tr('Üst kategori')}}<select v-model="parent" @change="draft"><option value="">{{tr('Ana seviye')}}</option><option v-for="r in active" :key="r.id" :value="'ID'+r.id">{{r.path}}</option></select></label>
    <label>{{tr('Her satıra bir kategori yolu')}}<textarea v-model="paths" @input="draft" rows="6" :placeholder="tr('Kitaplar')+' / '+tr('Bilim')+' / '+tr('Popüler Bilim')"></textarea></label>
    <details>
      <summary>{{tr('İlk seviyeye eklenecek ortak alanlar')}} · {{fields.length}}</summary>
      <Fields v-model="fields"/>
    </details>
    <button @click="make" :disabled="!paths.trim()">{{tr('Önizle')}}</button>
  </template>
  <template v-if="filename">
    <strong>{{filename}}</strong>
    <button @click="draft">{{tr('İptal')}}</button>
    <label v-if="signed"><input type="checkbox" v-model="mirror"> {{tr('Eşitle ve dosyada olmayan aktif kayıtları arşivle')}}</label>
    <p v-if="!mirror">{{tr('Dosyada olmayan kayıtlar korunur.')}}</p>
  </template>
  <template v-if="lines.length">
    <h3>{{tr('Değişiklik önizlemesi')}} · {{preview.changes.length}}</h3>
    <ol><li v-for="(change,i) in preview.changes" :key="i"><strong>{{change.action}} · {{change.row.Ref}}</strong> {{change.path}}
      <details><summary>{{tr('Ayrıntılar')}}</summary>{{change.details}}</details>
    </li></ol>
    <p v-if="preview.issue" role="alert">{{preview.issue}}</p>
    <p v-else-if="!preview.changes.length">{{tr('Eklenecek yeni kayıt yok.')}}</p>
    <button class="primary" :disabled="!!preview.issue||!preview.changes.length" @click="save">{{tr('Değişiklikleri uygula')}}</button>
  </template>
</fieldset>
<p role="alert" v-if="error">{{error}}</p>
</div>
</template>
<style scoped>
.exchange,.exchange fieldset{display:grid;gap:var(--size-14px);min-width:0;grid-template-columns:minmax(0,1fr);overflow-wrap:anywhere}
.exchange h2{font-size:var(--size-1_3rem);font-weight:700}
.actions{display:flex;gap:var(--size-8px);flex-wrap:wrap}
.exchange button,.actions label{border:var(--size-1px) solid var(--line);border-radius:var(--size-12px);padding:var(--size-10px);justify-content:center;min-height:var(--size-44px)}
.exchange textarea,.exchange select{width:var(--size-100pct);min-width:0}
.exchange ol{max-height:var(--size-40dvh);overflow:auto}
.exchange li{border-bottom:var(--size-1px) solid var(--line);padding:var(--size-8px)}
.exchange summary{cursor:pointer;font-weight:600}
.exchange p{font-size:var(--size-_9rem);color:var(--muted)}
.exchange [role=alert]{border-left:var(--size-3px) solid var(--color-f7821b);padding-left:var(--size-12px)}
</style>
