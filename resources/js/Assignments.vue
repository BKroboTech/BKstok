<script setup lang="ts">
import {tr} from './locale'

import {computed,ref} from 'vue'
import {code,labels,type Line,type Item,type StockData,type Assignment} from './stock'
import {decimal,formatTR as fmt} from './products'
const props=defineProps<{data:StockData,item:Item,busy:boolean,base:string}>()
const emit=defineEmits<{post:[Line[]]}>()
const action=ref('reserve'),device=ref<number>(),project=ref<number>()
const records=computed(()=>props.data.assignments.filter(r=>r.product_id===props.item.id))
const service=computed(()=>['maintenance','calibration'].includes(action.value))
const individual=computed(()=>props.item.tracking==='individual')
const photos=computed(()=>props.data.photos.filter(f=>individual.value?f.subject==='device'&&f.subject_id===device.value:f.subject==='product'&&f.subject_id===props.item.id))
const address=(id:number)=>props.data.locations.find(l=>l.id===id)?.path
const serial=(id:number|null)=>props.item.devices.find(d=>d.id===id)?.serial
const projectName=(id?:number)=>{
 const p=props.data.projects.find(p=>p.id===id)
 return p?'P'+String(p.number).padStart(4,'0')+' · '+p.name:''
}
const pattern=computed(()=>props.item.tracking==='measure'?'[0-9]{1,14}([.,][0-9]{1,4})?':'[0-9]{1,14}')
function submit(event:Event,r?:Assignment){
 const form=new FormData(event.currentTarget as HTMLFormElement)
 const get=(k:string)=>String(form.get(k)||'')||undefined
 const op=r?(event as SubmitEvent).submitter?.getAttribute('value')||'':action.value
 if(!op)return
 const line:Line={action:op,product_id:props.item.id,reason:get('reason')!,assignment_id:r?.id,
 quantity:individual.value?'1':decimal(get('amount')||''),device_id:Number(get('device'))||undefined,
 location_id:Number(get('place'))||undefined,project_id:Number(get('project'))||undefined,
 borrower:get('borrower'),due_on:get('due'),performed_on:get('date'),photo_id:get('photo'),
 document:get('document'),bucket:get('bucket')}
 emit('post',[line])
}
</script>
<template>
<div class="work grid gap-4">
<form class="panel grid gap-3" @submit.prevent="submit($event)">
<label>{{ tr('İşlem türü') }}<select v-model="action" @change="device=undefined">
<option v-for="a in ['project','reserve','lend','maintenance','calibration']" :key="a" :value="a">{{labels[a]}}</option>
</select></label>
<template v-if="action!=='project'">
<label v-if="action==='reserve'">{{ tr('Proje') }}<select name="project" required v-model="project"><option disabled :value="undefined">{{ tr('Proje seçin') }}</option><option v-for="p in data.projects" :key="p.id" :value="p.id">{{projectName(p.id)}}</option></select></label>
<p v-if="action==='reserve'&&!data.projects.length">{{ tr('İşlem türünden Yeni proje seçerek başlayın.') }}</p>
<label v-if="individual">{{ tr('Cihaz') }}<select name="device" required v-model="device"><option disabled :value="undefined">{{ tr('Seri seçin') }}</option><option v-for="d in item.devices" :key="d.id" :value="d.id">{{d.serial}} · {{address(d.location_id)}}</option></select></label>
<template v-if="service">
<label>{{ tr('İşlem tarihi') }}<input name="date" type="date" :value="data.today" :max="data.today" required></label>
<label>{{ tr('Sonraki kontrol') }}<input name="due" type="date"></label>
<label>{{ tr('Belge referansı') }}<input name="document" maxlength="120"></label>
<p>{{ tr('Bu kayıt stok bakiyesini değiştirmez.') }}</p>
</template>
<template v-else>
<label>{{ tr('Kaynak konum') }}<select name="place" required :key="device"><option value="">{{ tr('Konum seçin') }}</option>
<option v-for="b in item.balances.filter(b=>Number(b.available)>0&&(!individual||b.device_id===device))" :key="b.id" :value="b.location_id">{{address(b.location_id)}} · {{fmt(b.available)}} {{item.unit}}</option>
</select></label>
<label v-if="!individual">{{ tr('Miktar ·') }} {{item.unit}}<input name="amount" inputmode="decimal" :pattern="pattern" required></label>
<template v-if="action==='lend'">
<label>{{ tr('Teslim alan') }}<input name="borrower" required maxlength="150"></label>
<label>{{ tr('Beklenen iade') }}<input name="due" required type="date"></label>
<label v-if="photos.length">{{ tr('Teslim fotoğrafı') }}<select name="photo"><option value="">{{ tr('İsteğe bağlı') }}</option><option v-for="f in photos" :key="f.id" :value="f.id">{{f.name}}</option></select></label>
</template>
</template>
</template>
<label>{{action==='project'?tr('Proje adı'):tr('İşlem notu')}}<input name="reason" required :maxlength="action==='project'?150:255"></label>
<button class="primary" :disabled="busy">{{labels[action]}} {{ tr('kaydet') }}</button>
</form>
<details v-if="project&&action==='reserve'"><summary>{{ tr('Projenin tüm malzemeleri') }}</summary>
<p v-for="a in data.assignments.filter(a=>a.project_id===project&&!a.voided)" :key="a.id">{{code('R',a.number)}} · {{data.products.find(p=>p.id===a.product_id)?.name}} {{ tr('· Kalan') }} {{fmt(a.remaining)}} / {{fmt(a.quantity)}} {{data.products.find(p=>p.id===a.product_id)?.unit}}</p>
</details>
<article v-for="r in records" :key="r.id" class="panel grid gap-2">
<strong>{{code(r.kind==='lend'?'O':'R',r.number)}} · {{r.borrower||projectName(r.project_id)}}</strong>
<small>{{r.created_at}} · {{address(r.location_id)}} {{serial(r.device_id)}} · {{r.reason}}</small>
<p>{{r.voided?tr('Ters kayıt'):Number(r.remaining)===0?tr('Kapandı'):tr('Kalan')}} · {{fmt(r.remaining)}} / {{fmt(r.quantity)}} {{item.unit}}</p>
<p v-if="r.due_on">{{ tr('Beklenen iade ·') }} {{r.due_on}} <strong v-if="Number(r.remaining)>0&&r.due_on<=data.today">{{r.due_on===data.today?tr('Bugün'):tr('Gecikti')}}</strong></p>
<img v-if="r.photo_id" width="128" :alt="tr('Teslim fotoğrafı')" :src="base+'/media/'+(r.device_id?'device/'+r.device_id:'product/'+item.id)+'/'+r.photo_id+'/256'">
<details><summary>{{ tr('Bağlı hareketler') }}</summary>
<p v-for="h in data.history.filter(h=>data.events[h.id]===r.id)" :key="h.id">{{code('H',h.number)}} · {{labels[h.action]}} · {{fmt(h.quantity)}} {{h.unit}} · {{h.reason}}</p>
</details>
<form v-if="Number(r.remaining)>0" class="grid gap-2" @submit.prevent="submit($event,r)">
<label v-if="!individual">{{ tr('İşlem miktarı') }}<input name="amount" :value="String(r.remaining).replace(/\.0+$/,'').replace('.',',')" inputmode="decimal" required :pattern="pattern"></label>
<label v-if="r.kind==='lend'">{{ tr('İade durumu') }}<select name="bucket"><option value="available">{{ tr('Kullanılabilir') }}</option><option value="faulty">{{ tr('Arızalı') }}</option></select></label>
<label>{{ tr('Açıklama') }}<input name="reason" required maxlength="255"></label>
<button v-if="r.kind==='lend'" :disabled="busy" value="return">{{ tr('İade al') }}</button>
<template v-else><button :disabled="busy" value="release">{{ tr('Serbest bırak') }}</button>
<button v-if="item.kind==='consumable'" :disabled="busy" value="use_reserved">{{ tr('Projede tüket') }}</button></template>
</form>
</article>
<article v-for="s in data.services.filter(s=>s.product_id===item.id)" :key="s.id" class="panel">
<strong>{{labels[s.kind]}} · {{s.performed_on}} {{serial(s.device_id)}}</strong>
<p>{{s.reason}} {{s.document}}</p><small v-if="s.due_on">{{ tr('Sonraki kontrol ·') }} {{s.due_on}}</small>
</article>
</div>
</template>
<style scoped>
.work,.work .grid{grid-template-columns:minmax(0,1fr);overflow-wrap:anywhere}.work :is(input,select,label,button){min-width:0;max-width:var(--size-100pct)}
</style>
