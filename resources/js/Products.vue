<script setup lang="ts">
import {tr} from './locale'

import {ref,computed,onMounted} from 'vue'
import {ChevronLeft,ChevronRight,Plus,Package,Search,SlidersHorizontal} from '@lucide/vue'
import type {StockData,Item} from './stock'
import {formatTR} from './products'
import {api} from './api'
import {type Catalog,type Product,tracking,statuses,matches} from './products'
import Imports from './Imports.vue'
import TableImport from './TableImport.vue'
import ProductEditor from './ProductEditor.vue'
import ProductDetail from './ProductDetail.vue'

const props=defineProps<{path:string,title:string,initial?:number,adding?:boolean}>()
const emit=defineEmits(['close'])
const catalog=ref<Catalog>(),product=ref<Product>(),editor=ref(false),busy=ref(false)
const importing=ref(false),table=ref(false)
async function imported(count:number){
  table.value=false
  resetFilters()
  await load()
  info.value=count+(' '+tr('ürün taslağı oluşturuldu.'))
}
async function fromReview(id:number){importing.value=false;await load();await load(id)}
const detail=ref<InstanceType<typeof ProductDetail>>()
const info=ref(''),error=ref(''),query=ref(''),state=ref(''),filter=ref(''),min=ref(''),max=ref('')
const category=ref(0),locationFilter=ref(0),tag=ref(''),nameFilter=ref('')
const tags=computed(()=>[...new Set(catalog.value?.items.flatMap(p=>p.tags)||[])].sort())
function descendants(rows:{id:number,parent_id:number|null}[],root:number){
  const ids=new Set([root])
  for(const row of rows)if(row.parent_id&&ids.has(row.parent_id))ids.add(row.id)
  return ids
}
function fold(s:string){return s.toLowerCase().normalize('NFD').replace(/\p{M}/gu,'').replaceAll('ı','i')}
function resetFilters(){
  category.value=locationFilter.value=0
  nameFilter.value=tag.value=query.value=state.value=filter.value=min.value=max.value=''
}
const quantities=ref(new Map<number,Item>())
async function loadQuantities(){
  try{
    const stock:StockData=await api(props.path.slice(0,-9)+'/stock')
    quantities.value=new Map(stock.products.map(p=>[p.id,p]))
  }catch{quantities.value.clear()}
}
function available(id:number){
  const item=quantities.value.get(id)
  return item?formatTR(item.totals.available)+' '+item.unit:''
}
const fields=computed(()=>[...new Map((catalog.value?.items||[]).flatMap(p=>p.attributes)
  .filter(f=>['integer','quantity','decimal'].includes(f.type)).map(f=>[f.key+'|'+(f.unit||''),f])).entries()])
const visible=computed(()=>{
  const [key,unit]=filter.value.split('|')
  const search=fold(query.value.trim())
  const cats=descendants(catalog.value?.categories||[],category.value)
  const places=descendants(catalog.value?.locations||[],locationFilter.value)
  const needle=fold(nameFilter.value.trim())
  return catalog.value?.items.filter(p=>
    (!category.value||cats.has(p.category_id||0))&&
    (!tag.value||p.tags.includes(tag.value))&&(!needle||fold(p.name).includes(needle))&&
    (!locationFilter.value||p.location_ids?.some(id=>places.has(id))||
      quantities.value.get(p.id)?.balances.some(b=>places.has(b.location_id)&&[b.available,b.reserved,b.loaned,b.faulty].some(x=>Number(x)>0)))&&(state.value?p.status===state.value:p.status!=='archived')&&
    (!key||p.attributes.some(f=>matches(f,key,unit,min.value,max.value)))&&
    fold([p.code,p.name,p.brand,p.model,p.manufacturer,p.mpn,p.barcode,...p.tags,catalog.value?.categories.find(c=>c.id===p.category_id)?.path]
      .join(' ')).includes(search)
  )||[]
})
function back(){
  info.value=error.value=''
  if(table.value)table.value=false
  else if(importing.value)importing.value=false
  else if(editor.value)editor.value=false
  else if(product.value){product.value=undefined;void load()}
  else emit('close')
}
async function load(id?:number){
  busy.value=true;error.value=''
  try{
    if(id)product.value=await api(props.path+'/'+id)
    else catalog.value=await api(props.path)
  }catch(e){error.value=(e as Error).message}
  finally{busy.value=false}
}
onMounted(async()=>{
  await load()
  if(!catalog.value)return
  void loadQuantities()
  if(props.initial)await load(props.initial)
  else if(props.adding&&catalog.value.create&&catalog.value.categories.length)editor.value=true
})
let lastBody='',requestId=''
async function save(action:string,data:Record<string,unknown>){
  if(busy.value)return
  const path=props.path+(product.value?'/'+product.value.id:'')
  const body={action,version:product.value?.version,...data}
  const signature=path+JSON.stringify(body)
  if(signature!==lastBody){lastBody=signature;requestId=crypto.randomUUID()}
  busy.value=true;info.value=error.value=''
  try{
    const result=await api(path,product.value?'PATCH':'POST',{...body,request_id:requestId})
    lastBody=''
    editor.value=false
    detail.value?.reset()
    void loadQuantities()
    catalog.value=await api(props.path)
    product.value=await api(props.path+'/'+result.id)
    info.value=tr('Kayıt tamamlandı.')
  }catch(e){error.value=(e as Error).message}
  finally{busy.value=false}
}
</script>
<template>
<div class="identity products">
  <button class="back" :disabled="busy" @click="back"><ChevronLeft :size="18"/>{{table||importing?tr('Ürünler'):editor?tr('Vazgeç'):product?tr('Ürünler'):tr('Envanterler')}}</button>
  <p class="mb-3">{{title}}</p>
  <p role="alert" v-if="error">{{error}}</p>
  <p role="status" v-if="info">{{info}}</p>
  <template v-if="catalog">
    <TableImport v-if="table" :path="path.slice(0,-9)+'/table-import'" :catalog="catalog" @busy="busy=$event" @done="imported"/>
    <Imports v-else-if="importing" :path="path" :catalog="catalog" @open="fromReview" @close="back"/>
    <ProductEditor v-else-if="editor" :catalog="catalog" :product="product" :busy="busy" @cancel="back" @save="save('save',$event)"/>
    <ProductDetail v-else-if="product" :available="available(product.id)" :base="path.slice(0,-9)" ref="detail" :catalog="catalog" :p="product" :busy="busy" @save="save" @edit="editor=true;info=error=''"/>
    <template v-else>
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h1>{{ tr('Ürünler') }}</h1>
        <button v-if="catalog.create" :disabled="busy||!catalog.categories.length" @click="table=true;info=error=''">{{ tr('Tablodan içe aktar') }}</button>
        <button v-if="catalog.ai" @click="importing=true;info=error=''">{{ tr('AI Import') }}</button><button v-if="catalog.create" class="primary" :disabled="busy||!catalog.categories.length" @click="editor=true;info=error=''"><Plus :size="17"/>{{ tr('Yeni ürün') }}</button>
      </div>
      <p v-if="catalog.create&&!catalog.categories.length">{{ tr('Önce Depolama bölümünde bir kategori oluşturun veya kategori erişimi isteyin.') }}</p>
      <label class="flex items-center gap-2"><Search :size="18"/><input type="search" :placeholder="tr('Ad, kod, model, barkod veya etiket')" :aria-label="tr('Ürün ara')" v-model="query"></label>
      <div class="chips" v-if="catalog.categories.length">
        <button :aria-pressed="!category" @click="category=0">{{ tr('Tümü') }}</button>
        <button v-for="c in catalog.categories" :key="c.id" :aria-pressed="category===c.id" @click="category=c.id">{{c.path}}</button>
      </div>
      <details>
        <summary><SlidersHorizontal :size="18"/>{{ tr('Filtreler ·') }} {{visible.length}} {{ tr('ürün') }}</summary>
        <div class="grid gap-2 sm:grid-cols-2">
          <label>{{tr('Kategori filtresi')}}<select v-model="category"><option :value="0">{{tr('Tümü')}}</option><option v-for="c in catalog.categories" :key="c.id" :value="c.id">{{c.path}}</option></select></label>
          <label>{{tr('Depolama alanı')}}<select v-model="locationFilter"><option :value="0">{{tr('Tümü')}}</option><option v-for="l in catalog.locations" :key="l.id" :value="l.id">{{l.path}} {{l.physical_code}}</option></select></label>
          <label>{{tr('Ürün etiketi')}}<select v-model="tag"><option value="">{{tr('Tümü')}}</option><option v-for="t in tags" :key="t" :value="t">{{t}}</option></select></label>
          <label>{{tr('Ürün adında geçen')}}<input type="search" v-model="nameFilter"></label>
          <label>{{ tr('Kayıt durumu') }}<select v-model="state"><option value="">{{ tr('Arşiv dışı') }}</option><option v-for="(label,k) in statuses" :key="k" :value="k">{{label}}</option></select></label>
          <label>{{ tr('Teknik alan') }}<select v-model="filter"><option value="">{{ tr('Tümü') }}</option><option v-for="[k,f] in fields" :value="k" :key="k">{{f.label}} {{f.unit}}</option></select></label>
          <template v-if="filter"><label>{{ tr('En az') }}<input inputmode="decimal" v-model="min"></label><label>{{ tr('En çok') }}<input inputmode="decimal" v-model="max"></label></template>
        </div>
        <button @click="resetFilters">{{ tr('Filtreleri temizle') }}</button>
      </details>
      <p v-if="!visible.length">{{ tr('Bu görünümde ürün yok.') }}</p>
      <button v-for="p in visible" :key="p.id" class="product-row" @click="load(p.id)" :disabled="busy">
        <span v-if="p.cover" class="thumb"><img loading="lazy" :src="path.slice(0,-9)+'/media/product/'+p.id+'/'+p.cover?.id+'/256'" alt=""><small v-if="p.cover?.ai">{{ tr('AI temsili') }}</small></span>
        <Package v-else class="shrink-0" :size="22"/>
        <div class="min-w-0 flex-1"><small>{{p.code}} · {{tracking[p.tracking]}}</small><strong class="block">{{p.name}}</strong><small>{{p.brand}} {{p.model}}</small></div>
        <small>{{statuses[p.status]}}<b v-if="available(p.id)" class="stock-pill">{{ tr('Stok') }} {{available(p.id)}}</b></small><ChevronRight :size="16" class="shrink-0"/>
      </button>
    </template>
    <p v-if="editor&&error" role="alert">{{error}}</p>
  </template>
</div>
</template>
<style scoped>
.products{overflow-wrap:anywhere}
.stock-pill{display:block;border-radius:var(--size-9px);background:var(--soft);color:var(--fg);padding:var(--size-4px);margin-top:var(--size-4px);max-width:var(--size-110px)}
.products .back{border:0;padding:0}
.products .product-row{width:var(--size-100pct);text-align:left;padding:var(--size-14px) var(--size-10px);border:var(--size-1px) solid var(--edge);border-radius:var(--size-16px);margin:var(--size-10px) 0;background:var(--card);box-shadow:0 var(--size-5px) var(--size-16px) var(--color-0c5b8d10)}
.products :deep(small){font-size:var(--size-13px);font-weight:400;color:var(--muted)}
.products :deep(h2){font-weight:600}
.products :deep(.record){padding:var(--size-16px);background:var(--bg);margin-top:var(--size-12px);border-radius:var(--size-14px)}
.products :deep(dl){display:grid;grid-template-columns:1fr 2fr;gap:var(--size-8px) var(--size-16px);padding:var(--size-16px) 0}
.products :deep(dt){color:var(--muted)}
.products :deep(textarea){display:block;margin:var(--size-6px) 0;width:var(--size-100pct);padding:var(--size-10px);border:var(--size-1px) solid var(--line);border-radius:var(--size-12px);font-weight:400}
.products :deep(select),.products :deep(input){max-width:var(--size-100pct);min-width:0}
.products :deep(.field-panel){padding:var(--size-12px);background:var(--bg);border-radius:var(--size-12px)}
.products :deep([role=alert]){padding:var(--size-10px);border-left:var(--size-4px) solid var(--color-ef5350);background:var(--bg)}
@media(max-width:var(--breakpoint-440)){.products :deep(button){padding:var(--size-8px);font-size:var(--size-13px);gap:var(--size-5px)}}
</style>
