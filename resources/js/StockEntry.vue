<script setup lang="ts">
import {computed,ref,watch} from 'vue'
import {choices,labels,type Item,type Line,type StockData} from './stock'
import {decimal,formatTR} from './products'
const props=defineProps<{item:Item,data:StockData,busy:boolean}>()
const emit=defineEmits<{post:[Line[]],queue:[Line]}>()
const options=computed(()=>props.data.actions.filter(a=>Object.hasOwn(labels,a)&&
  !['project','reserve','release','use_reserved','lend','return','maintenance','calibration','approve','reject','reverse','adjust'].includes(a)&&(a!=='consume'||props.item.kind==='consumable')&&
  (a!=='purchase'||props.item.purchases.length)))
const action=ref(options.value[0])
const location=ref<number>(),destination=ref<number>(),device=ref<number>(),purchase=ref<number>()
const unit=ref(props.item.unit),qty=ref(''),reason=ref(''),document=ref(''),bucket=ref('available')
const serial=computed(()=>props.item.tracking==='individual')
const source=computed(()=>props.item.balances.find(b=>b.location_id===location.value&&(!serial.value||b.device_id===device.value)))
const available=computed(()=>source.value?.[bucket.value==='available'?'available':'faulty']??'0')
watch(action,()=>{
  bucket.value=action.value==='repair'?'faulty':'available'
  qty.value='';unit.value=props.item.unit;purchase.value=undefined
})
watch(device,()=>{location.value=props.item.devices.find(d=>d.id===device.value)?.location_id})
function submit(event:Event){
  const line:Line={action:action.value,product_id:props.item.id,reason:reason.value,location_id:location.value,
    device_id:device.value,bucket:bucket.value,document:document.value}
  if(action.value==='purchase'){
    line.purchase_id=purchase.value
    line.quantity=String(props.item.purchases.find(p=>p.id===purchase.value)?.quantity)
  }else{
    line.quantity=serial.value&&action.value!=='count'?'1':decimal(qty.value)
    line.unit=unit.value
  }
  if(action.value==='count')line.cutoff=props.item.cutoff
  if(action.value==='transfer')line.destination_id=destination.value
  if((event as SubmitEvent).submitter?.id==='queue'){
    emit('queue',line);qty.value=''
  }else emit('post',[line])
}
</script>
<template>
<form v-if="options.length" @submit.prevent="submit" class="grid gap-3">
  <label>İşlem<select v-model="action"><option v-for="a in options" :key="a" :value="a">{{labels[a]}}</option></select></label>
  <label v-if="serial">Cihaz<select required v-model="device"><option disabled :value="undefined">Seri seçin</option>
    <option v-for="d in item.devices" :key="d.id" :value="d.id">{{item.code}}-{{String(d.number).padStart(3,'0')}} · {{d.serial}}</option>
  </select></label>
  <label v-if="action==='purchase'">Satın alma<select required v-model="purchase"><option disabled :value="undefined">Kayıt seçin</option>
    <option v-for="p in item.purchases" :key="p.id" :value="p.id">{{p.purchased_on}} · {{p.supplier}} · {{formatTR(p.quantity)}} {{item.unit}}</option>
  </select></label>
  <div class="grid gap-2 sm:grid-cols-2">
    <label>{{action==='transfer'?'Kaynak':'Konum'}}<select required v-model="location">
      <option disabled :value="undefined">Konum seçin</option>
      <option v-for="l in data.locations" :key="l.id" :value="l.id">{{l.path}}</option>
    </select></label>
    <label v-if="action==='transfer'">Hedef<select required v-model="destination"><option disabled :value="undefined">Hedef seçin</option>
      <option v-for="l in data.locations" :key="l.id" :value="l.id" :disabled="l.id===location">{{l.path}}</option>
    </select></label>
    <label v-if="!['fault','repair','count','consume'].includes(action)">Stok grubu<select v-model="bucket"><option value="available">Kullanılabilir</option><option value="faulty">Arızalı</option></select></label>
  </div>
  <p v-if="action==='count'">Bu konumdaki fiziksel miktarı girin. Fark varsa onaya gönderilir.</p>
  <div v-if="action!=='purchase'&&(!serial||action==='count')" class="grid grid-cols-2 gap-2">
    <label>{{action==='count'?'Sayılan':'Miktar'}}<input required v-model="qty" :inputmode="item.tracking==='measure'?'decimal':'numeric'" :pattern="item.tracking==='measure'?'[0-9]{1,14}([.,][0-9]{1,4})?':'[0-9]{1,14}'"></label>
    <label>Birim<select v-model="unit"><option v-for="u in choices(item)" :key="u" :value="u">{{u==='@pack'?'Paket':u}}</option></select></label>
  </div>
  <button v-if="action==='transfer'&&!serial&&location" type="button" @click="qty=String(available).replace(/\.0+$/,'').replace('.',',');unit=item.unit">Tümünü seç · {{formatTR(available)}} {{item.unit}}</button>
  <label>İşlem nedeni<input required v-model="reason" maxlength="255"></label>
  <label v-if="action!=='count'">Belge referansı (isteğe bağlı)<input v-model="document" maxlength="120"></label>
  <div class="flex flex-wrap gap-2">
    <button class="primary" :disabled="busy">{{action==='count'?'Sayımı kaydet':'Hareketi kaydet'}}</button>
    <button v-if="action==='transfer'" id="queue" :disabled="busy">Toplu transfere ekle</button>
  </div>
</form>
</template>
