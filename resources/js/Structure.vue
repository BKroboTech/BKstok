<script setup lang="ts">
import {tr,language} from './locale'

import MediaPanel from './MediaPanel.vue'
import {computed,onMounted,ref} from 'vue'
import {Folder,Cpu,Wrench,Cable,Box,Layers,Battery,Lightbulb,ChevronLeft,ChevronRight,Search,Plus,Archive,Users,Download,Warehouse,Tags,PackageOpen} from '@lucide/vue'
import {api} from './api'
import {type Row,type Field,types,split,saveTemplate} from './structure'
import Fields from './Fields.vue'
import BulkLocations from './BulkLocations.vue'
import TreeExchange from './TreeExchange.vue'
const exchange=ref(false)
async function applied(count:number){
  exchange.value=false;search.value='';await load()
  if(!message.value)message.value=tr('İşlenen kayıt')+' · '+count
}
const bulk=ref(false)
async function created(count:number){
  bulk.value=false;search.value='';await load(false)
  if(!message.value)message.value=tr('Oluşturulan konum sayısı')+' · '+count
}

const props=defineProps<{path:string,title:string,admin:boolean,initial?:number}>()
defineEmits(['close'])
const icons:Record<string,typeof Folder>={Folder,Cpu,Wrench,Cable,Box,Layers,Battery,Lightbulb}
const cat=ref(false),archive=ref(false),busy=ref(false),message=ref(''),search=ref('')
const rows=ref<Row[]>([]), selected=ref<Row>(), target=ref<number>(), access=ref(false)
const draft=ref<Row & {fields:Field[]}>()
const users=ref<{id:number,username:string,allowed:boolean}[]>([])
const endpoint=computed(()=>props.path+(cat.value?'/categories':'/locations'))
const folded=ref(new Set<number>())
const branches=computed(()=>new Set(rows.value.filter(r=>!r.archived).map(r=>r.parent_id)))
function toggle(id:number){
  if(folded.value.has(id))folded.value.delete(id)
  else folded.value.add(id)
}
const hidden=computed(()=>{
  const ids=new Set<number>()
  if(!archive.value&&!search.value.trim()){
    for(const row of rows.value){
      if(row.parent_id&&(folded.value.has(row.parent_id)||ids.has(row.parent_id)))ids.add(row.id)
    }
  }
  return ids
})
const visible=computed(()=>rows.value.filter(r=>!hidden.value.has(r.id)&&r.archived===archive.value&&
  [r.path,r.kind,r.physical_code,...r.tags??[],...(r.effective??[]).flatMap(f=>[f.label,f.key,f.unit,types[f.type]])]
    .join(' ').toLocaleLowerCase(language).includes(search.value.trim().toLocaleLowerCase(language))))
const destinations=computed(()=>{
  const exclude=new Set([draft.value?.id??selected.value?.id])
  return rows.value.filter(row=>{
    if(row.parent_id&&exclude.has(row.parent_id))exclude.add(row.id)
    return !exclude.has(row.id)&&!row.archived
  })
})
const inherited=computed(()=>rows.value.find(r=>r.id===draft.value?.parent_id)?.effective||[])
function back(){
  draft.value=undefined;selected.value=undefined;target.value=undefined;access.value=false;message.value=''
}
async function load(category=cat.value){
  back();folded.value.clear();busy.value=true;rows.value=[];cat.value=category
  try{rows.value=(await api(endpoint.value)).nodes}
  catch(e){message.value=(e as Error).message}
  finally{busy.value=false}
}
onMounted(async()=>{
  await load()
  if(props.initial)selected.value=rows.value.find(r=>r.id===props.initial&&!r.archived)
})
function switchTab(value:boolean){
  archive.value=false;search.value='';load(value)
}
function edit(row?:Row,parent_id:number|null=null){
  draft.value=row?JSON.parse(JSON.stringify(row)):{
    id:0,parent_id,name:'',position:0,path:'',depth:0,archived:false,kind:tr('Kutu'),
    fields:[],color:'#0D70B0',icon:'Folder',tags:[]
  }
  if(draft.value)draft.value.fields??=[]
  message.value=''
}
async function permissions(){
  busy.value=true
  try{users.value=await api(endpoint.value+'/'+selected.value!.id);access.value=true}
  catch(e){message.value=(e as Error).message}
  finally{busy.value=false}
}
let pendingKey='',pendingBody=''
async function save(action:string){
  if(busy.value)return
  const d=draft.value
  const id=d?d.id:selected.value?.id
  if(action==='merge'&&!confirm(tr('Alt kategoriler, alanlar ve etiketler hedefe taşınacak. Kaynak arşivlenecek. Devam edilsin mi?')))return
  if(action==='remove'&&!confirm(tr('Bu kayıt listeden kaldırılacak. Devam edilsin mi?')))return
  const data=d?{name:d.name,parent_id:d.parent_id,position:d.position,...(cat.value?
    {tags:d.tags,icon:d.icon,color:d.color,fields:d.fields}:{kind:d.kind,physical_code:d.physical_code})}:
    action==='access'?{users:users.value.filter(u=>u.allowed).map(u=>u.id)}:action==='merge'?{target:target.value}:{}
  const path=endpoint.value+(id?'/'+id:'')
  const body=JSON.stringify([path,action,data])
  if(pendingBody!==body){pendingKey=crypto.randomUUID();pendingBody=body}
  busy.value=true
  try{
    await api(path,id?'PATCH':'POST',{action,...data,request_id:pendingKey})
    pendingBody='';search.value='';archive.value=action==='archive'
    await load()
    if(!message.value)message.value=tr('Değişiklik kaydedildi.')
  }catch(e){message.value=(e as Error).message}
  finally{busy.value=false}
}
</script>

<template>
<div class="structure identity">
  <p v-if="bulk||exchange">{{title}}</p>
  <TreeExchange v-if="exchange&&admin" :key="endpoint" :cat="cat" :endpoint="endpoint" :rows="rows" @saved="applied" @cancel="exchange=false"/>
  <BulkLocations v-else-if="bulk&&admin" :key="endpoint" :rows="rows" :endpoint="endpoint" @saved="created" @cancel="bulk=false"/>
  <template v-else>
  <button class="back" :disabled="busy" @click="draft||selected?back():$emit('close')"><ChevronLeft :size="18"/>{{draft||selected?tr('Listeye dön'):tr('Envanterler')}}</button>
  <p class="wrap-anywhere">{{title}}</p>
  <h1>{{draft?(draft.id?tr('Düzenle ve taşı'):cat?tr('Yeni kategori'):tr('Yeni konum')):selected?.name||tr('Depolama ve kategoriler')}}</h1>
  <p v-if="message" role="status">{{message}}</p>
  <form v-if="draft" class="grid gap-3" @submit.prevent="save('save')">
    <label>{{cat?tr('Kategori adı'):tr('Konum adı')}}<input required maxlength="120" v-model="draft.name"></label>
    <label>{{cat?tr('Üst kategori'):tr('Üst konum')}}<select v-model="draft.parent_id">
      <option :value="null">{{ tr('Ana seviye') }}</option>
      <option v-for="r in destinations" :key="r.id" :value="r.id">{{r.path}}</option>
    </select></label>
    <div class="grid sm:grid-cols-2 gap-3" v-if="!cat">
      <label>{{ tr('Konum türü') }}<input list="kinds" required maxlength="40" v-model="draft.kind" :disabled="!!draft.code"></label>
      <datalist id="kinds"><option v-for="k in [tr('Oda'),tr('Dolap'),tr('Keson'),tr('Raf'),tr('Çekmece'),tr('Kutu'),tr('Bölme')]" :key="k">{{k}}</option></datalist>
      <label>{{ tr('Fiziksel kod (isteğe bağlı)') }}<input maxlength="64" v-model="draft.physical_code"></label>
      <small v-if="draft.kind===tr('Kutu')">{{draft.code||tr('Kutu kodu kaydedildiğinde atanır.')}}</small>
    </div>
    <label>{{ tr('Sıra') }}<input type="number" required min="0" max="999999" v-model.number="draft.position"></label>
    <template v-if="cat">
      <div class="flex gap-2 items-center flex-wrap">
        <label>{{ tr('Renk') }}<input type="color" v-model="draft.color"></label>
        <button v-for="(svg,key) in icons" type="button" :key="key" :title="String(key)" :aria-label="String(key)" :aria-pressed="draft.icon===key" @click="draft.icon=String(key)"><component :is="svg" :size="18"/></button>
      </div>
      <label>{{ tr('Etiketler (virgülle)') }}<input :value="draft.tags?.join(', ')" @change="draft.tags=split(($event.target as HTMLInputElement).value)"></label>
      <p v-if="inherited.length">{{ tr('Devralınan alanlar ·') }} {{inherited.map(f=>f.label).join(', ')}}</p>
      <Fields v-model="draft.fields"/>
    </template>
    <button class="primary" :disabled="busy">{{ tr('Kaydet') }}</button>
  </form>
  <div v-else-if="selected" class="grid gap-4">
    <p>{{selected.path}}</p>
    <details v-if="!cat&&!archive"><summary>{{ tr('Konum medyası') }}</summary>
      <MediaPanel :key="selected.id" :base="path" :record="selected.id" location/>
    </details>
    <template v-if="access">
      <strong>{{ tr('Görüntüleme izni') }}</strong>
      <p>{{ tr('Yalnızca bu kaydı kapsar. Görüntülemek için üst kayıtların tamamına izin gerekir. Yöneticilerin erişimi her zaman açıktır.') }}</p>
      <p v-if="!users.length">{{ tr('Önce envantere operatör veya izleyici ekleyin.') }}</p>
      <label v-for="u in users" :key="u.id" class="flex items-center gap-2"><input type="checkbox" v-model="u.allowed">{{u.username}}</label>
      <button :disabled="busy" class="primary" @click="save('access')">{{ tr('İzinleri kaydet') }}</button>
    </template>
    <template v-else>
      <div v-if="cat">
        <small>{{selected.tags?.join(' · ')}}</small>
        <h2>{{ tr('Teknik şablon') }}</h2>
        <p v-if="!selected.effective?.length">{{ tr('Teknik alan tanımlanmadı.') }}</p>
        <div v-for="f in selected.effective" :key="f.key" class="field-panel my-2">
          <strong>{{f.label}}</strong> · {{types[f.type]}} {{f.unit}}
          <p>{{f.key}} {{f.options?.join(' · ')}} {{selected.fields?.some(a=>a.key===f.key)?'':' · Üst kategoriden'}}</p>
        </div>
        <button v-if="admin&&selected.fields?.length" @click="saveTemplate(selected)"><Download :size="16"/>{{ tr('Yerel alanları indir') }}</button>
      </div>
      <div class="field-panel" v-else>{{selected.kind}} · {{selected.code||tr('Konum')}}<p>{{ tr('Fiziksel kod ·') }} {{selected.physical_code||tr('Girilmedi')}}</p></div>
      <p v-if="selected.merged_into">{{ tr('Birleştirildi ·') }} {{rows.find(r=>r.id===selected?.merged_into)?.name}}</p>
      <template v-else-if="admin">
        <div class="flex gap-2 flex-wrap" v-if="!selected.archived">
          <button class="primary" @click="edit(selected)">{{ tr('Düzenle ve taşı') }}</button>
          <button @click="edit(undefined,selected.id)"><Plus :size="16"/>{{ tr('Alt kayıt') }}</button>
          <button :disabled="busy" @click="permissions"><Users :size="16"/>{{ tr('İzinler') }}</button>
          <button :disabled="busy" @click="save('archive')">{{ tr('Arşivle') }}</button>
        </div>
        <button v-else :disabled="busy" @click="save('restore')">{{ tr('Arşivden çıkar') }}</button>
        <details v-if="cat&&!selected.archived"><summary>{{ tr('Kategorileri birleştir') }}</summary>
          <label>{{ tr('Hedef kategori') }}<select v-model="target"><option v-for="r in destinations" :key="r.id" :value="r.id">{{r.path}}</option></select></label>
          <button :disabled="!target||busy" @click="save('merge')">{{ tr('Birleştir') }}</button>
        </details>
        <button :disabled="busy" @click="save('remove')">{{ tr('Kaydı sil') }}</button>
      </template>
    </template>
  </div>
  <template v-else>
    <div class="grid grid-cols-2 gap-1 my-4">
      <button :aria-pressed="!cat" :disabled="busy" @click="switchTab(false)"><Warehouse/>{{ tr('Depolama') }}</button>
      <button :aria-pressed="cat" :disabled="busy" @click="switchTab(true)"><Tags/>{{ tr('Kategoriler') }}</button>
    </div>
    <div class="flex flex-wrap gap-2 items-center mb-3">
      <label class="flex items-center gap-2 flex-1 min-w-0"><Search :size="18"/><input type="search" :aria-label="tr('Ara')" v-model="search" :placeholder="cat?tr('Ad, etiket, alan veya birim'):tr('Ad veya kod')"></label>
      <button v-if="admin" :aria-pressed="archive" :aria-label="tr('Arşiv')" :title="tr('Arşiv')" @click="archive=!archive"><Archive :size="17"/></button>
      <button v-if="admin&&!archive" :disabled="busy" class="primary" @click="edit()"><Plus :size="16"/>{{ tr('Ekle') }}</button>
    </div>
    <button v-if="admin&&!cat&&!archive" class="mb-3" :disabled="busy" @click="bulk=true"><Plus :size="16"/>{{tr('Toplu oluştur')}}</button>
    <button v-if="admin&&!archive" class="mb-3" :disabled="busy" @click="exchange=true">{{cat?tr('Toplu kategori ve aktarım'):tr('Excel / JSON')}}</button>
    <div v-if="!visible.length" class="text-center py-8"><PackageOpen class="mx-auto" :size="40"/><p>{{busy?tr('Yükleniyor…'):search?tr('Eşleşen kayıt yok.'):archive?tr('Arşiv boş.'):tr('Görüntülenecek kayıt yok.')}}</p></div>
    <div v-for="r in visible" :key="r.id" class="branch" :style="{paddingLeft:Math.min(4,r.depth)*12+'px'}">
      <button v-if="!archive&&!search.trim()&&branches.has(r.id)" :aria-label="r.name+(' '+tr('alt kayıtları'))" :aria-expanded="!folded.has(r.id)" @click="toggle(r.id)"><ChevronRight :class="{'rotate-90':!folded.has(r.id)}"/></button>
      <button class="tree-row" @click="selected=r;message=''">
      <component :is="icons[r.icon||'']||(r.code?Box:Warehouse)" class="shrink-0" :size="21" :style="{color:r.color}"/>
      <div class="text-left flex-1 min-w-0 wrap-anywhere">
        <strong>{{r.code?r.code+' · ':''}}{{r.name}}</strong>
        <small>{{cat?r.effective?.length+' alan':[r.kind,r.physical_code].filter(Boolean).join(' · ')}} {{r.depth?' / '+r.path.split(' / ').slice(0,-1).join(' / '):''}}</small>
      </div>
      <ChevronRight :size="16" class="shrink-0"/>
    </button>
    </div>
  </template>
</template>
</div>
</template>
<style scoped>
.structure{overflow-wrap:anywhere}
.branch{display:flex;align-items:center;gap:5px}
.branch button[aria-expanded]{padding:0;border:none;color:var(--accent)}
.branch .tree-row{min-width:0;flex:1}
h1,h2{margin:10px 0 16px;font-weight:600}
:deep(.field-panel){border-radius:16px;background:var(--bg);padding:14px}
:deep(.filepick){position:relative;cursor:pointer;display:flex;gap:8px;align-items:center;padding:10px;border-radius:12px;border:1px solid var(--line)}
:deep(.filepick:focus-within){outline:2px solid #1d91d5}
:deep(.filepick input[type=file]){position:absolute!important;width:1px!important;min-height:1px!important;height:1px!important;padding:0!important}
.structure .tree-row{display:flex;width:100%;padding:14px 10px;border:0;border-bottom:1px solid var(--line);border-radius:0}
.tree-row small{display:block;color:var(--muted);font-weight:400}
.structure .back{border:0;padding:0}
.structure :is(input,select){min-width:0;max-width:100%}
@media(max-width:440px){.structure button{font-size:13px;padding:8px;gap:4px}.structure button>svg{width:16px}}
</style>
