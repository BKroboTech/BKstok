<script setup lang="ts">
import {tr} from './locale'

import {computed,ref} from 'vue'
import ProductGallery from './ProductGallery.vue'
import MediaPanel from './MediaPanel.vue'
import QrcodeVue from 'qrcode.vue'
import {Pencil,Archive,Plus} from '@lucide/vue'
import {tracking,kinds,physical,working,statuses,actions,display,decimal,formatTR,type Product,type Catalog} from './products'
const props=defineProps<{available:string,base:string,catalog:Catalog,p:Product,busy:boolean}>()
const emit=defineEmits<{edit:[],save:[action:string,data:Record<string,unknown>]}>()
const tab=ref(tr('Genel'))
const archived=computed(()=>props.p.status==='archived')
const tabs=computed(()=>[tr('Genel'),tr('Teknik'),tr('Konumlar'),tr('Medya'),...(props.p.tracking==='individual'?[tr('Cihazlar')]:[]),
  ...(props.catalog.admin?[tr('Satın alma'),tr('Notlar'),tr('Geçmiş')]:[])])
const location=(id:number)=>props.catalog.locations.find(l=>l.id===id)?.path
const entry=ref<HTMLFormElement>()
function submit(action:string,event:Event){
  const form=event.currentTarget as HTMLFormElement
  const data=Object.fromEntries(new FormData(form))
  if(action==='purchase'){
    data.quantity=decimal(String(data.quantity))
    data.unit_price=decimal(String(data.unit_price))
  }
  if(action!=='condition')entry.value=form
  emit('save',action,data)
}
function archive(){
  if(confirm(archived.value?tr('Ürün taslak olarak geri alınsın mı?'):tr('Ürün arşivlensin mi?')))
    emit('save',archived.value?'restore':'archive',{})
}
defineExpose({reset:()=>entry.value?.reset()})
</script>
<template>
<div class="grid gap-4">
  <ProductGallery v-if="tab===tr('Genel')" :key="p.id" :path="base+'/media/product/'+p.id"/>
  <div class="flex flex-wrap items-start justify-between gap-3">
    <div class="min-w-0 flex-1"><small>{{p.code}} · {{statuses[p.status]}}</small><h1>{{p.name}}</h1>
      <p v-if="available">{{ tr('Kullanılabilir stok ·') }} {{available}}</p>
      <p>{{catalog.categories.find(c=>c.id===p.category_id)?.path}}</p></div>
    <QrcodeVue :value="'urn:uuid:'+p.uuid" :size="90" :margin="4" level="M" render-as="svg" :title="tr('Ürün QR')"/>
  </div>
  <div class="flex flex-wrap gap-2" v-if="catalog.edit">
    <button v-if="!archived" class="primary" @click="emit('edit')" :disabled="busy"><Pencil :size="16"/>{{ tr('Düzenle') }}</button>
    <button v-if="catalog.admin" @click="archive" :disabled="busy"><Archive :size="16"/>{{archived?tr('Taslağa al'):tr('Arşivle')}}</button>
  </div>
  <div class="flex flex-wrap gap-1" :aria-label="tr('Ürün bölümleri')">
    <button v-for="name in tabs" :key="name" :aria-pressed="tab===name" @click="tab=name">{{name}}</button>
  </div>
  <MediaPanel v-if="tab===tr('Medya')" :key="p.id" :base="base" :record="p.id" :devices="p.devices" :purchases="p.purchases"/>
  <div v-if="tab===tr('Genel')">
    <a v-if="catalog.export" class="underline" :href="base+'/imports?export='+p.id" download>{{ tr('Ürün paketi indir (.bkstok)') }}</a>
    <strong>{{p.summary}}</strong>
    <dl><template v-for="(value,label) in {'Ürün türü':kinds[p.kind],'Takip':tracking[p.tracking]+' · '+p.unit,'Marka':p.brand,'Üretici':p.manufacturer,'Model':p.model,'MPN':p.mpn,'Barkod':p.barcode,'Fiziksel':physical[p.physical||''],'Çalışma':working[p.working||''],'Etiketler':p.tags.join(' · '),'Oluşturma':p.created_at}" :key="label"><dt>{{tr(label)}}</dt><dd>{{value||'—'}}</dd></template></dl>
    <p class="whitespace-pre-line">{{p.description}}</p>
  </div>
  <div v-if="tab===tr('Teknik')">
    <p v-if="!p.attributes.length">{{ tr('Henüz teknik alan yok.') }}</p>
    <dl><template v-for="f in p.attributes" :key="f.key"><dt>{{f.label}}{{f.custom?(' '+tr('· özel')):''}}</dt><dd>{{display(f.value,f.type)}} {{f.value!=null?f.unit:''}}</dd></template></dl>
  </div>
  <div v-if="tab===tr('Konumlar')">
    <p>{{ tr('Bu bağlantılar stok bakiyesi göstermez.') }}</p>
    <p v-if="!p.location_ids.length&&!p.devices.length">{{ tr('Henüz konum atanmadı.') }}</p>
    <div class="record" v-for="id in p.location_ids" :key="id">{{location(id)}}</div>
    <div class="record" v-for="d in p.devices" :key="d.code">{{d.code}} · {{location(d.location_id)}}</div>
  </div>
  <div v-if="tab===tr('Cihazlar')">
    <form v-if="catalog.edit&&!archived" class="grid gap-2" @submit.prevent="submit('device',$event)">
      <label>{{ tr('Seri numarası') }}<input required name="serial" maxlength="120"></label>
      <label>{{ tr('Cihaz konumu') }}<select required name="location_id"><option value="">{{ tr('Konum seçin') }}</option><option v-for="l in catalog.locations" :key="l.id" :value="l.id">{{l.path}}</option></select></label>
      <label>{{ tr('Fiziksel durum') }}<select name="physical" required><option value="">{{ tr('Seçin') }}</option><option v-for="(label,k) in physical" :key="k" :value="k">{{label}}</option></select></label>
      <label>{{ tr('Çalışma durumu') }}<select name="working" required><option value="">{{ tr('Seçin') }}</option><option v-for="(label,k) in working" :key="k" :value="k">{{label}}</option></select></label>
      <button class="primary" :disabled="busy"><Plus :size="16"/>{{ tr('Cihaz ekle') }}</button>
    </form>
    <article class="record flex gap-3 flex-wrap justify-between" v-for="d in p.devices" :key="d.uuid+p.version">
      <div><strong>{{d.code}}</strong><p>{{d.serial}} · {{location(d.location_id)}}</p><p>{{physical[d.physical]}} · {{working[d.working]}}</p></div>
      <QrcodeVue :value="'urn:uuid:'+d.uuid" :size="94" :margin="4" render-as="svg" :title="tr('Cihaz QR')"/>
      <details class="basis-full" v-if="catalog.edit&&!archived">
        <summary>{{ tr('Cihaz durumunu güncelle') }}</summary>
        <form @submit.prevent="submit('condition',$event)">
          <input type="hidden" name="device_id" :value="d.id">
          <label>{{ tr('Fiziksel durum') }}<select :value="d.physical" name="physical"><option v-for="(label,k) in physical" :key="k" :value="k">{{label}}</option></select></label>
          <label>{{ tr('Çalışma durumu') }}<select :value="d.working" name="working"><option v-for="(label,k) in working" :key="k" :value="k">{{label}}</option></select></label>
          <button :disabled="busy">{{ tr('Durumu kaydet') }}</button>
        </form>
      </details>
    </article>
  </div>
  <div v-if="catalog.admin&&tab===tr('Satın alma')">
    <form v-if="!archived" class="grid sm:grid-cols-2 gap-2" @submit.prevent="submit('purchase',$event)">
      <label>{{ tr('Satın alma tarihi') }}<input required name="purchased_on" type="date"></label>
      <label>{{ tr('Tedarikçi') }}<input required name="supplier" maxlength="160"></label>
      <label>{{ tr('Miktar ·') }} {{p.unit}}<input required name="quantity"
        :inputmode="p.tracking==='measure'?'decimal':'numeric'"
        :pattern="p.tracking==='measure'?'[0-9]{1,14}([.,][0-9]{1,4})?':'[0-9]{1,14}'"></label>
      <label>{{ tr('Birim fiyat') }}<input required name="unit_price" inputmode="decimal" pattern="[0-9]{1,14}([.,][0-9]{1,4})?"></label>
      <label>{{ tr('Para birimi') }}<input required name="currency" value="TRY" maxlength="3" pattern="[A-Z]{3}"></label>
      <label>{{ tr('Fatura numarası') }}<input name="invoice" maxlength="100"></label>
      <label>{{ tr('Garanti bitişi') }}<input type="date" name="warranty_until"></label>
      <label>{{ tr('Satın alma bağlantısı') }}<input type="url" name="url" maxlength="1024"></label>
      <small class="sm:col-span-2">{{p.tracking==='measure'?tr('Miktar ve birim fiyat en fazla dört ondalık basamak alır.'):tr('Adet tam sayı olmalıdır. Birim fiyat en fazla dört ondalık basamak alır.')}} {{ tr('Sayıları binlik ayırıcı kullanmadan girin. Bu kayıt stok girişi oluşturmaz.') }}</small>
      <button class="primary sm:col-span-2" :disabled="busy">{{ tr('Alımı kaydet') }}</button>
    </form>
    <article v-for="a in p.purchases" :key="a.id" class="record">
      <strong>{{a.supplier}} · {{a.purchased_on}}</strong>
      <p>{{formatTR(a.quantity)}} {{p.unit}} × {{formatTR(a.unit_price)}} = {{formatTR(a.total)}} {{a.currency}}</p>
      <p>{{ tr('Fatura ·') }} {{a.invoice||'—'}} {{ tr('· Garanti bitişi ·') }} {{a.warranty_until||'—'}}</p>
      <a v-if="a.url" class="underline" target="_blank" rel="noopener noreferrer" :href="a.url">{{ tr('Satın alma bağlantısı') }}</a>
    </article>
  </div>
  <p v-if="catalog.admin&&tab===tr('Notlar')" class="whitespace-pre-line">{{p.notes||tr('Not eklenmedi.')}}</p>
  <div v-if="catalog.admin&&tab===tr('Geçmiş')">
    <article v-for="e in p.history" :key="e.id" class="record"><strong>{{actions[e.action]}}</strong>
      <p>{{e.username}} · {{e.created_at}}</p><small>{{JSON.parse(e.changed).join(', ')}}</small></article>
  </div>
</div>
</template>
