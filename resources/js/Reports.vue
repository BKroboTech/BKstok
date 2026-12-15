<script setup lang="ts">
import {ref,onMounted} from 'vue'
import Vault from './Vault.vue'
import {api} from './api'
import {formatTR as fmt} from './products'
import {levels} from './stock'
const props=defineProps<{path:string,title:string}>()
defineEmits(['close'])
type Row={unit_price?:string,currency?:string,purchased_on?:string,valuation?:string,code:string,name:string,unit:string,category:string,owned:string,physical:string,available:string,faulty:string,reserved:string,loaned:string,level:string,need:string}
type Summary={totals:Record<string,string>,missing:number,rows:Row[],categories:{id:number,path:string}[],export:boolean,admin:boolean}
const revision=ref(0),vault=ref(false),data=ref<Summary>(),category=ref(''),busy=ref(false),error=ref('')
function url(format?:string){
 const params=new URLSearchParams()
 if(category.value)params.set('category',category.value)
 if(format)params.set('format',format)
 return props.path+'/reports?'+params
}
async function load(){
 busy.value=true;error.value=''
 try{data.value=await api(url());revision.value++}
 catch{data.value=undefined;error.value='Rapor alınamadı. Erişim izninizi kontrol edin.'}
 finally{busy.value=false}
}
function printReport(){window.print()}
onMounted(load)
</script>
<template>
<section class="identity report grid gap-4">
<div class="flex flex-wrap gap-2 controls">
<button @click="$emit('close')">Envanterler</button>
<button v-if="data?.admin" @click="vault=!vault">{{vault?'Rapora dön':'Yedekler'}}</button><button v-if="!vault" @click="load" :disabled="busy">Yenile</button>
</div>
<h1>{{title}} · Envanter raporu</h1>
<p v-if="error" role="alert">{{error}}</p>
<Vault v-if="data?.admin" :key="path+revision" :expanded="vault" :path="path+'/vault'" class="controls"/><template v-if="!vault&&data">
<label class="controls">Rapor kategorisi<select :disabled="busy" v-model="category" @change="load">
<option value="">Tüm kategoriler</option>
<option v-for="c in data.categories" :value="String(c.id)" :key="c.id">{{c.path}}</option>
</select></label>
<div v-if="data.export&&!busy" class="controls flex flex-wrap items-center gap-3">
<a v-for="f in ['xlsx','csv','json']" :key="f" :href="url(f)" download class="underline">{{f.toUpperCase()}}</a>
<button @click="printReport">Yazdır / PDF</button>
</div>
<p>{{data.rows.length}} aktif ürün</p>
<div v-if="data.admin">
<strong>Son alış fiyatıyla sahip olunan stok</strong>
<p v-for="(total,currency) in data.totals" :key="currency">{{fmt(total)}} {{currency}}</p>
<p>Fiyatı bulunmayan ürün sayısı · {{data.missing}}</p>
</div>
<article v-for="r in data.rows" :key="r.code" class="grid gap-2">
<small>{{r.category}} · {{r.code}}</small>
<strong>{{r.name}} · {{levels[r.level]}}</strong>
<dl class="grid grid-cols-2 sm:grid-cols-3 gap-2">
<div v-for="(v,k) in {'Kullanılabilir':r.available,'Fiziksel':r.physical,'Sahip olunan':r.owned,'Rezerve':r.reserved,'Ödünç':r.loaned,'Arızalı':r.faulty}" :key="k">
<dt>{{k}}</dt><dd>{{fmt(v)}} {{r.unit}}</dd>
</div>
</dl>
<p v-if="data.admin">{{r.valuation!=null?r.purchased_on+' · '+fmt(r.unit_price!)+' '+r.currency+' × '+fmt(r.owned)+' = '+fmt(r.valuation)+' '+r.currency:'Alış fiyatı yok'}}</p>
</article>
</template>
</section>
</template>
<style scoped>
.report{grid-template-columns:minmax(0,1fr);overflow-wrap:anywhere}.report article{padding:14px;border:1px solid var(--line);border-radius:14px;break-inside:avoid}.report dt,small{font-size:12px;color:var(--muted)}.report dd{font-weight:600}.report select{max-width:100%}
@media print{.controls,:global(header),:global(form[action="/logout"]){display:none!important}.report,.report *{color:black!important;background:white!important}}
</style>
