<script setup lang="ts">
import {tr,language} from './locale'

import {computed,onMounted,ref} from 'vue'
import {ChevronLeft,ArrowRightLeft,RefreshCw,Search,ShoppingCart,Box} from '@lucide/vue'
import {api} from './api'
import {formatTR as fmt,decimal} from './products'
import {code,levels,labels,states,ruleLabels,type Line,type StockData,type Item} from './stock'
import Assignments from './Assignments.vue'
import StockEntry from './StockEntry.vue'
const props=defineProps<{path:string,title:string}>()
const emit=defineEmits(['close'])
const data=ref<StockData>(),selected=ref<number>(),query=ref(''),tab=ref(tr('Bakiyeler'))
const item=computed(()=>data.value?.products.find(p=>p.id===selected.value))
const busy=ref(false),alert=ref(''),success=ref(''),queue=ref<Line[]>([]),needs=ref(false)
const product=(id:number)=>data.value?.products.find(p=>p.id===id)
const place=(id?:number|null)=>data.value?.locations.find(l=>l.id===id)?.path||'—'
const serial=(id:number|null)=>item.value?.devices.find(d=>d.id===id)?.serial
const shortage=(p:Item)=>['empty','critical','low'].includes(p.totals.level)&&Number(p.totals.need)>0
const filtered=computed(()=>data.value?.products.filter(p=>(!needs.value||shortage(p))&&
  (p.code+' '+p.name).toLocaleLowerCase(language).includes(query.value.toLocaleLowerCase(language))))
const history=computed(()=>data.value?.history.filter(h=>h.product_id===selected.value)||[])
const counts=computed(()=>data.value?.counts.filter(c=>c.product_id===selected.value)||[])
const tabs=computed(()=>[tr('Bakiyeler'),...(data.value?.actions.length?[tr('İşlem'),tr('Hareketler')]:[]),
  ...(data.value?.actions.includes('count')?[tr('Sayımlar')]:[]),...(data.value?.admin?[tr('Proje ve ödünç'),tr('Eşikler')]:[])])
function open(id?:number){
  selected.value=id;tab.value=tr('Bakiyeler');success.value=alert.value=''
}
let requestId='',signature=''
const revision=ref(0)
async function load(){
  busy.value=true;alert.value=''
  try{data.value=await api(props.path);revision.value++}
  catch(e){alert.value=(e as Error).message;data.value=undefined}
  finally{busy.value=false}
}
onMounted(load)
async function post(lines:Line[],batch=false){
  if(busy.value)return
  const body=JSON.stringify(lines)
  if(body!==signature){requestId=crypto.randomUUID();signature=body}
  busy.value=true;alert.value=success.value=''
  try{
    await api(props.path,'POST',{request_id:requestId,lines})
    signature=''
    if(batch)queue.value=[]
    await load()
    success.value=tr('Kaydedildi.')
    if(tab.value===tr('İşlem'))tab.value=lines[0].action==='count'?tr('Sayımlar'):tr('Bakiyeler')
  }catch(e){alert.value=(e as Error).message}
  finally{busy.value=false}
}
function review(action:string,id:number,bucket='available'){
  const reason=prompt(labels[action]+(' '+tr('· İşlem nedenini girin')))
  if(!reason?.trim()||!item.value)return
  post([{action,product_id:item.value.id,reason,bucket,...(action==='reverse'?{movement_id:id}:{count_id:id})}])
}
function rules(event:Event){
  const fields=Object.fromEntries(Array.from(new FormData(event.currentTarget as HTMLFormElement),([k,v])=>[k,decimal(String(v))||null]))
  post([{product_id:selected.value!,action:'rules',reason:tr('Stok eşikleri ve ambalaj'),...fields}])
}
function close(){
  if(selected.value)open()
  else if(!queue.value.length||confirm(tr('Bekleyen transferler kaydedilmeden çıkılsın mı?')))emit('close')
}
</script>
<template>
<div class="stock identity">
  <div class="flex justify-between items-center gap-2">
    <button :disabled="busy" @click="close"><ChevronLeft :size="16"/>{{selected?tr('Stok listesi'):tr('Envanterler')}}</button>
    <button :aria-label="tr('Yenile')" :disabled="busy" @click="load"><RefreshCw :size="16"/></button>
  </div>
  <p>{{title}}</p>
  <h1>{{item?item.code+' · '+item.name:tr('Stok yönetimi')}}</h1>
  <p v-if="alert" role="alert">{{alert}}</p><p v-if="success" role="status">{{success}}</p>
  <div v-if="queue.length" class="panel">
    <strong>{{ tr('Toplu transfer ·') }} {{queue.length}}</strong>
    <div v-for="(l,i) in queue" :key="i" class="flex flex-wrap gap-2 items-center justify-between">
      <small>{{product(l.product_id)?.code}} · {{place(l.location_id)}} → {{place(l.destination_id)}} · {{l.quantity}} {{l.unit}}</small>
      <button :disabled="busy" @click="queue.splice(i,1)">{{ tr('Kaldır') }}</button>
    </div>
    <button :disabled="busy" class="primary" @click="post(queue,true)"><ArrowRightLeft :size="16"/>{{ tr('Tümünü aktar') }}</button>
  </div>
  <template v-if="data&&!item">
    <template v-if="data.admin">
      <button class="panel" v-for="r in data.assignments.filter(r=>r.due_on&&r.due_on<=data!.today&&Number(r.remaining)>0)" :key="r.id" @click="open(r.product_id);tab=tr('Proje ve ödünç')">
        {{r.due_on===data.today?tr('Bugün iade'):tr('Geciken iade')}} · {{code('O',r.number)}} · {{product(r.product_id)?.name}} · {{r.due_on}}
      </button>
    </template>
    <div class="flex flex-wrap gap-2 items-center my-4">
      <label class="flex items-center gap-2 min-w-0 flex-1"><Search :size="18"/><input type="search" :aria-label="tr('Stok ara')" v-model="query" :placeholder="tr('Ad veya kod')"></label>
      <button :aria-pressed="needs" @click="needs=!needs"><ShoppingCart :size="17"/>{{ tr('İhtiyaç listesi') }}</button>
    </div>
    <p v-if="needs">{{ tr('Düşük stokta hedefe ulaşmak için gereken miktar gösterilir. Sipariş verilmez.') }}</p>
    <p v-if="!filtered?.length">{{needs?tr('Hedefi tanımlanmış bir ihtiyaç bulunamadı.'):tr('Görüntülenecek aktif ürün yok.')}}</p>
    <button class="stock-row" v-for="p in filtered" :key="p.id" @click="open(p.id)">
      <Box :size="21" class="shrink-0"/><div class="flex-1 min-w-0 text-left"><strong>{{p.name}}</strong><small>{{p.code}}</small></div>
      <div class="text-right"><strong>{{fmt(needs?p.totals.need:p.totals.available)}} {{p.unit}}</strong><small :class="p.totals.level">{{levels[p.totals.level]}}</small></div>
    </button>
  </template>
  <template v-if="data&&item">
    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 my-4">
      <div class="stat" v-for="(value,name) in {'Kullanılabilir':item.totals.available,'Fiziksel':item.totals.physical,'Sahip olunan':item.totals.owned,'Arızalı':item.totals.faulty,'Rezerve':item.totals.reserved,'Ödünç':item.totals.loaned}" :key="name"><small>{{tr(name)}}</small><strong>{{fmt(value)}} {{item.unit}}</strong></div>
    </div>
    <p :class="item.totals.level">{{levels[item.totals.level]}} <span v-if="shortage(item)">{{ tr('· İhtiyaç') }} {{fmt(item.totals.need)}} {{item.unit}}</span></p>
    <div class="flex flex-wrap gap-1 my-4"><button v-for="t in tabs" :key="t" :aria-pressed="tab===t" :disabled="busy" @click="tab=t;alert=success=''">{{t}}</button></div>
    <template v-if="tab===tr('Bakiyeler')">
      <p v-if="!item.balances.length">{{ tr('Henüz stok hareketi yok.') }}</p>
      <div v-for="b in item.balances" :key="b.id" class="panel">
        <strong>{{place(b.location_id)}} {{serial(b.device_id)}}</strong>
        <p>{{ tr('Kullanılabilir ·') }} {{fmt(b.available)}} {{item.unit}} {{ tr('· Arızalı ·') }} {{fmt(b.faulty)}} {{item.unit}}</p>
      </div>
    </template>
    <Assignments v-if="data.admin&&tab===tr('Proje ve ödünç')" :key="revision" :item="item" :data="data" :busy="busy" :base="path.slice(0,-6)" @post="post"/>
    <StockEntry v-if="tab===tr('İşlem')" :key="revision" :item="item" :data="data" :busy="busy" @post="post" @queue="queue.push($event)"/>
    <template v-if="tab===tr('Hareketler')">
      <p v-if="!history.length">{{ tr('Henüz hareket yok.') }}</p>
      <article class="panel" v-for="h in history" :key="h.id">
        <small>{{code('H',h.number)}} · {{h.created_at}} {{serial(h.device_id)}}</small>
        <strong>{{labels[h.action]}} · {{fmt(h.quantity)}} {{h.unit}}</strong>
        <p>{{place(h.source_id)}} → {{place(h.destination_id)}}</p>
        <small v-if="h.source_before!=null">{{ tr('Kaynak') }} {{fmt(h.source_before)}} → {{fmt(h.source_after)}}</small>
        <small v-if="h.destination_before!=null">{{ tr('Hedef') }} {{fmt(h.destination_before)}} → {{fmt(h.destination_after)}}</small>
        <p v-if="h.actor_id">#{{h.actor_id}} · {{h.reason}} {{h.document}}</p>
        <small v-if="history.some(r=>r.reverse_of===h.id)">{{ tr('Ters kayıt oluşturuldu') }}</small>
        <button v-else-if="data.admin&&!h.reverse_of" :disabled="busy" @click="review('reverse',h.id)">{{ tr('Ters kayıt') }}</button>
      </article>
    </template>
    <template v-if="tab===tr('Sayımlar')">
      <p v-if="!counts.length">{{ tr('Henüz sayım yok.') }}</p>
      <article v-for="c in counts" :key="c.id" class="panel">
        <small>{{code('S',c.number)}} · {{states[c.status]}} · {{c.created_at}}</small>
        <strong>{{place(c.location_id)}} {{serial(c.device_id)}}</strong>
        <p>{{ tr('Beklenen') }} {{fmt(c.expected)}} {{ tr('· Sayılan') }} {{fmt(c.observed)}} {{ tr('· Fark') }} {{fmt(c.difference)}} {{item.unit}}</p>
        <p>{{c.reason}}</p>
        <div class="flex flex-wrap gap-2" v-if="data.admin&&c.status==='pending'">
          <button :disabled="busy" @click="review('approve',c.id)">{{ tr('Kullanılabilire uygula') }}</button>
          <button :disabled="busy" @click="review('approve',c.id,'faulty')">{{ tr('Arızalıya uygula') }}</button>
          <button :disabled="busy" @click="review('reject',c.id)">{{ tr('Reddet') }}</button>
        </div>
      </article>
    </template>
    <form v-if="tab===tr('Eşikler')&&data.admin" :key="revision" class="grid gap-2" @submit.prevent="rules">
      <p>{{ tr('İsteğe bağlı ·') }} {{item.unit}} {{ tr('cinsinden girin. Boş alanlar devre dışı kalır.') }}</p>
      <label v-for="(label,k) in ruleLabels" :key="k">{{label}}<input :name="k" inputmode="decimal" :value="String(item.rules?.[k]??'').replace('.',',')" pattern="[0-9]{1,14}([.,][0-9]{1,4})?"></label>
      <button class="primary" :disabled="busy">{{ tr('Eşikleri kaydet') }}</button>
    </form>
    <p v-if="alert" role="alert">{{alert}}</p>
  </template>
</div>
</template>
<style scoped>
.stock{overflow-wrap:anywhere}
.stock h1{margin-top:var(--size-8px)}
.stock small{display:block;color:var(--muted);font-weight:400}
.stock .stock-row{display:flex;text-align:left;width:var(--size-100pct);gap:var(--size-12px);border:none;border-bottom:var(--size-1px) solid var(--line);border-radius:0;padding:var(--size-14px) var(--size-4px)}
.panel,.stat{padding:var(--size-14px);background:var(--bg);border-radius:var(--size-14px)}
.panel{margin:var(--size-12px) 0}
.stat strong{font-size:var(--size-18px)}
.stock :is(.empty,.critical,.low,.normal,.excess){border-left:var(--size-5px) solid;padding-left:var(--size-8px)}
.stock .critical{border-color:var(--accent)}.stock .empty{border-color:var(--color-ef5350)}.stock .low{border-color:var(--color-f59e0b)}.stock .normal{border-color:var(--color-22c55e)}.stock .excess{border-color:var(--color-1d91d5)}
.stock [role=alert]{border-left:var(--size-4px) solid var(--color-ef5350);padding:var(--size-10px);background:var(--bg)}
.stock :deep(select),.stock :deep(input){max-width:var(--size-100pct);min-width:0}
@media(max-width:var(--breakpoint-440)){.stock :deep(button){font-size:var(--size-13px);padding:var(--size-8px);gap:var(--size-4px)}.stat{padding:var(--size-9px)}.stat strong{font-size:var(--size-15px)}}
</style>
