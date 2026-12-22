<script setup lang="ts">
import {tr,language} from './locale'

import {computed,onMounted,onUnmounted,ref,watch} from 'vue'
import {Package,Warehouse,CheckCircle,TriangleAlert,CircleX,Layers,Folder,Search,ArrowRight,Box,LayoutGrid,List,ChevronLeft,ChevronRight} from '@lucide/vue'
import {api} from './api'
import {type StockData,levels} from './stock'
import {formatTR} from './products'
const props=defineProps<{base:string}>()
const emit=defineEmits<{open:[id:number],storage:[id?:number],stock:[]}>()
type OverviewItem=Pick<StockData['products'][number],'id'|'name'|'code'|'cover'|'totals'|'unit'>&{balances:{location_id:number}[]}
type Summary=Pick<StockData,'locations'|'actions'|'admin'|'today'>&{products:OverviewItem[],trend:Record<string,number>}
const data=ref<Summary>(),failed=ref(false),query=ref('')
onMounted(async()=>{
  try{data.value=await api(props.base+'/stock?overview=1')}catch{failed.value=true}
})
const items=computed(()=>data.value?.products||[])
const stats=computed(()=>{
  const count=(...keys:string[])=>items.value.filter(p=>keys.includes(p.totals.level)).length
  return [
    {label:tr('Toplam ürün'),icon:Package,n:items.value.length},
    {label:tr('Depolama alanı'),icon:Warehouse,n:data.value?.locations.length||0},
    {label:tr('Yeterli'),icon:CheckCircle,n:count('normal','excess')},
    {label:tr('Minimum'),icon:TriangleAlert,n:count('low','critical')},
    {label:tr('Tükendi'),icon:CircleX,n:count('empty')},
    {label:tr('Rezerve'),icon:Layers,n:items.value.filter(p=>Number(p.totals.reserved)>0).length}
  ]
})
const ring=computed(()=>{
  const total=items.value.length
  if(!total)return 'var(--edge)'
  const first=100*stats.value[2].n/total
  const second=first+100*stats.value[3].n/total
  return 'conic-gradient(var(--stock-ready) '+first+'%,var(--stock-low) 0 '+second+'%,var(--stock-critical) 0)'
})
const searchBox=ref<HTMLInputElement>()
const status=ref(''),place=ref(0),cards=ref(false),page=ref(0)
const size=8
watch([status,place,query],()=>page.value=0)
function focusSearch(event:KeyboardEvent){
  if((event.ctrlKey||event.metaKey)&&event.key.toLowerCase()==='k'&&searchBox.value){
    event.preventDefault()
    searchBox.value.focus()
    searchBox.value.select()
  }
}
onMounted(()=>window.addEventListener('keydown',focusSearch))
onUnmounted(()=>window.removeEventListener('keydown',focusSearch))
const matches=computed(()=>{
  const text=query.value.trim().toLocaleLowerCase(language)
  return items.value.filter(p=>
    (!status.value||p.totals.level===status.value)&&
    (!place.value||p.balances.some(b=>b.location_id===place.value))&&
    (p.name+' '+p.code).toLocaleLowerCase(language).includes(text))
})
const rows=computed(()=>matches.value.slice(page.value*size,(page.value+1)*size))
const alerts=computed(()=>items.value.filter(p=>['empty','critical','low'].includes(p.totals.level)))
const trend=computed(()=>{
  const today=data.value?.today||new Intl.DateTimeFormat('sv-SE',{timeZone:'Europe/Istanbul'}).format(new Date())
  const [year,month]=today.split('-').map(Number)
  const counts=new Map(Object.entries(data.value?.trend||{}))
  return Array.from({length:6},(_,i)=>{
    const date=new Date(Date.UTC(year,month-6+i,1))
    return {month:date.toLocaleString(language,{month:'short',timeZone:'UTC'}),n:counts.get(date.toISOString().slice(0,7))||0}
  })
})
const peak=computed(()=>Math.max(1,...trend.value.map(m=>m.n)))
const locations=computed(()=>new Map(data.value?.locations.map(l=>[l.id,l.path])))
</script>
<template>
<p v-if="failed" role="alert">{{ tr('Stok özeti alınamadı. Envantere erişiminizi kontrol edin.') }}</p>
<p v-else-if="!data" role="status">{{ tr('Stok özeti yükleniyor…') }}</p>
<div v-else class="overview">
  <div class="metrics">
    <div v-for="s in stats" :key="s.label">
      <component :is="s.icon" :size="30"/><b>{{s.n}}</b><span>{{s.label}}</span>
    </div>
  </div>
  <div class="insights" :class="{withTrend:data.actions.length||data.admin}">
    <article v-if="data.actions.length||data.admin"><h2>{{ tr('Stok hareketleri · 6 ay') }}</h2>
      <div class="bars"><div v-for="m in trend" :key="m.month">{{m.n}}<i :style="{height:(84*m.n/peak)+'px'}"></i>{{m.month}}</div></div>
    </article>
    <article><h2>{{ tr('Stok dağılımı') }}</h2>
      <div class="distribution"><div class="ring" :style="{background:ring}"><b>{{items.length}}</b></div>
        <div><div v-for="s in stats.slice(2,5)" :key="s.label">{{s.label}} · {{s.n}}</div></div>
      </div>
    </article>
    <article><button @click="emit('stock')">{{ tr('Stok uyarıları') }} <ArrowRight :size="16"/></button>
      <p v-if="!alerts.length">{{ tr('Minimum seviyede veya tükenmiş ürün yok.') }}</p>
      <button v-for="p in alerts.slice(0,4)" :key="p.id" class="line" @click="emit('open',p.id)"><span>{{p.name}}</span><small :class="p.totals.level">{{levels[p.totals.level]}}</small></button>
    </article>
    <article><button @click="emit('storage')">{{ tr('Depolama alanları') }} <ArrowRight :size="16"/></button>
      <p v-if="!data.locations.length">{{ tr('Görünür konum yok.') }}</p>
      <button v-for="l in data.locations.slice(0,4)" :key="l.id" class="line" @click="emit('storage',l.id)"><Folder :size="17"/>{{l.path}}</button>
    </article>
  </div>
  <article>
    <div class="flex flex-wrap items-center justify-between gap-2"><h2>{{ tr('Envanter listesi') }}</h2>
      <label class="finder"><Search/><input ref="searchBox" v-model="query" type="search" :aria-label="tr('Stokta ara')" aria-keyshortcuts="Control+k Meta+k" :placeholder="tr('Ürün veya kod ara')"><kbd>Ctrl K</kbd></label>
    </div>
    <div class="list-tools">
      <select :aria-label="tr('Konuma göre süz')" v-model="place"><option :value="0">{{ tr('Tüm konumlar') }}</option><option v-for="l in data.locations" :key="l.id" :value="l.id">{{l.path}}</option></select>
      <select :aria-label="tr('Stok durumuna göre süz')" v-model="status"><option value="">{{ tr('Tüm durumlar') }}</option><option v-for="(name,key) in levels" :key="key" :value="key">{{name}}</option></select>
      <button v-if="query||place||status" @click="query=status='';place=0">{{ tr('Filtreleri temizle') }}</button>
      <div class="view-switch">
        <button :aria-label="tr('Liste görünümü')" :aria-pressed="!cards" @click="cards=false"><List/></button>
        <button :aria-label="tr('Kart görünümü')" :aria-pressed="cards" @click="cards=true"><LayoutGrid/></button>
      </div>
    </div>
    <p v-if="place">{{ tr('Miktar ve durum tüm görünür konumların toplamına aittir.') }}</p>
    <div :class="{'stock-cards':cards}">
    <p v-if="!matches.length">{{query||status||place?tr('Eşleşen ürün yok.'):tr('Gösterilecek stok kaydı yok.')}}</p>
    <div v-if="matches.length&&!cards" class="inventory-line column-head"><span></span><span>{{ tr('Ürün') }}</span><span>{{ tr('Konum') }}</span><span>{{ tr('Kullanılabilir') }}</span><span>{{ tr('Durum') }}</span></div>
    <button v-for="p in rows" :key="p.id" class="inventory-line" @click="emit('open',p.id)">
      <span v-if="p.cover" class="thumb"><img loading="lazy" :src="base+'/media/product/'+p.id+'/'+p.cover.id+'/256'" alt=""><small v-if="p.cover.ai">{{ tr('AI temsili') }}</small></span>
      <Box v-else/><span>{{p.name}}<small>{{p.code}}</small></span>
      <span>{{locations.get(place||p.balances[0]?.location_id)||'—'}}{{!place&&p.balances.length>1?' …':''}}</span>
      <span>{{formatTR(p.totals.available)}} {{p.unit}}</span>
      <small :class="p.totals.level">{{levels[p.totals.level]}}</small>
    </button>
    </div>
    <div v-if="matches.length>size" class="pages">
      <button :disabled="!page" :aria-label="tr('Önceki sayfa')" @click="page--"><ChevronLeft/></button>
      <span aria-live="polite">{{page*size+1}}–{{page*size+rows.length}} / {{matches.length}}</span>
      <button :disabled="(page+1)*size>=matches.length" :aria-label="tr('Sonraki sayfa')" @click="page++"><ChevronRight/></button>
    </div>
  </article>
</div>
</template>
