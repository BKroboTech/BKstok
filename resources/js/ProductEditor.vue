<script setup lang="ts">
import {tr} from './locale'

import {computed,ref} from 'vue'
import Fields from './Fields.vue'
import ProductValues from './ProductValues.vue'
import {physical,working,tracking,kinds,statuses,decimal,type Product,type Catalog} from './products'
import {type Field,split} from './structure'

const props=defineProps<{catalog:Catalog,product?:Product,busy:boolean}>()
const emit=defineEmits<{save:[data:Record<string,unknown>],cancel:[]}>()
const p=props.product
const form=ref({
  name:p?.name||'',category_id:p?.category_id||null,kind:p?.kind||'asset',tracking:p?.tracking||'quantity',
  unit:p?.unit||'adet',status:p?.status||'draft',physical:p?.physical||null,working:p?.working||null,
  brand:p?.brand,manufacturer:p?.manufacturer,model:p?.model,mpn:p?.mpn,barcode:p?.barcode,
  summary:p?.summary,description:p?.description,notes:p?.notes,location_ids:[...p?.location_ids||[]]
})
const tags=ref(p?.tags.join(', ')||'')
const custom=ref<Field[]>([])
const values=ref<Record<string,string|string[]|null>>(Object.create(null))
for(const attribute of p?.attributes||[]){
  const {value,custom:local,...def}=attribute
  if(local)custom.value.push({...def,options:def.options?[...def.options]:undefined})
  values.value[def.key]=Array.isArray(value)?[...value]:value
}
const fields=computed(()=>props.catalog.categories.find(c=>c.id===form.value.category_id)?.effective||[])
const orphaned=computed(()=>p?.attributes.filter(a=>!a.custom&&a.value!=null&&!fields.value.some(f=>f.key===a.key&&a.type===f.type&&f.unit===a.unit))||[])
const keep=ref(false)
function save(){
  const result:Record<string,unknown>=Object.create(null)
  for(const field of [...fields.value,...custom.value]){
    const val=values.value[field.key]
    result[field.key]=typeof val==='string'&&['decimal','quantity'].includes(field.type)?decimal(val):val??null
  }
  const data={...form.value,tags:split(tags.value),custom:custom.value,values:result}
  if(!props.catalog.admin)delete data.notes
  if(data.tracking==='individual')data.location_ids=[]
  emit('save',data)
}
</script>
<template>
<form class="grid gap-4" @submit.prevent="save">
  <h1>{{p?tr('Ürünü düzenle'):tr('Yeni ürün')}}</h1>
  <label>{{ tr('Ürün adı') }}<input required maxlength="180" v-model="form.name"></label>
  <label>{{ tr('Ana kategori') }}<select required v-model="form.category_id" @change="keep=false">
    <option disabled :value="null">{{ tr('Kategori seçin') }}</option>
    <option v-for="c in catalog.categories" :key="c.id" :value="c.id">{{c.path}}</option>
  </select></label>
  <div class="grid sm:grid-cols-2 gap-3">
    <label>{{ tr('Ürün türü') }}<select v-model="form.kind"><option v-for="(name,k) in kinds" :key="k" :value="k">{{name}}</option></select></label>
    <label>{{ tr('Takip tipi') }}<select v-model="form.tracking" :disabled="!!p" @change="form.unit=form.tracking==='measure'?'m':'adet'">
      <option v-for="(name,k) in tracking" :key="k" :value="k">{{name}}</option>
    </select></label>
    <label v-if="form.tracking==='measure'">{{ tr('Ölçü birimi') }}<input required v-model="form.unit" :disabled="!!p" maxlength="24"></label>
    <label>{{ tr('Kayıt durumu') }}<select v-model="form.status" :disabled="!catalog.admin&&p?.status==='active'">
      <option v-for="k in ['draft','pending','active']" :key="k" :value="k" :disabled="k==='active'&&!catalog.admin">{{statuses[k]}}</option>
    </select></label>
    <label>{{ tr('Fiziksel durum') }}<select v-model="form.physical"><option :value="null">{{ tr('Belirtilmedi') }}</option><option v-for="(name,k) in physical" :key="k" :value="k">{{name}}</option></select></label>
    <label>{{ tr('Çalışma durumu') }}<select v-model="form.working"><option :value="null">{{ tr('Belirtilmedi') }}</option><option v-for="(name,k) in working" :key="k" :value="k">{{name}}</option></select></label>
  </div>
  <p v-if="!p">{{ tr('Kayıttan sonra takip tipi ve birim sabit kalır.') }}</p>
  <details open><summary>{{ tr('Kimlik ve açıklama') }}</summary>
    <div class="grid sm:grid-cols-2 gap-x-3">
      <label>{{ tr('Marka') }}<input v-model="form.brand"></label>
      <label>{{ tr('Üretici') }}<input v-model="form.manufacturer"></label>
      <label>{{ tr('Model') }}<input v-model="form.model"></label>
      <label>MPN<input v-model="form.mpn"></label>
      <label>{{ tr('Üretici barkodu') }}<input v-model="form.barcode"></label>
      <label>{{ tr('Etiketler (virgülle)') }}<input v-model="tags"></label>
    </div>
    <label>{{ tr('Kısa açıklama') }}<input v-model="form.summary" maxlength="255"></label>
    <label>{{ tr('Açıklama') }}<textarea v-model="form.description" rows="3" maxlength="8000"/></label>
  </details>
  <div class="grid gap-2">
    <h2>{{ tr('Teknik özellikler') }}</h2>
    <p v-if="!fields.length">{{ tr('Kategori şablonunda tanımlı alan yok.') }}</p>
    <ProductValues :fields="fields" v-model="values"/>
    <label v-if="orphaned.length"><input type="checkbox" v-model="keep" required> {{ tr('Değişen alanları kontrol ettim. Eski değerlerin kaldırılmasını onaylıyorum ·') }} {{orphaned.map(f=>f.label).join(', ')}}</label>
  </div>
  <details><summary>{{ tr('Ürüne özel alanlar ·') }} {{custom.length}}</summary>
    <Fields v-model="custom"/>
    <ProductValues :fields="custom.filter(f=>/^[a-z][a-z0-9_]*$/.test(f.key))" v-model="values"/>
  </details>
  <fieldset v-if="form.tracking!=='individual'"><legend>{{ tr('Bağlı konumlar') }}</legend>
    <p>{{ tr('Konum seçmek stok miktarını değiştirmez.') }}</p>
    <label class="flex items-center gap-2" v-for="l in catalog.locations" :key="l.id"><input type="checkbox" v-model="form.location_ids" :value="l.id">{{l.path}}</label>
  </fieldset>
  <label v-if="catalog.admin">{{ tr('Yönetici notu') }}<textarea rows="3" v-model="form.notes" maxlength="8000"/></label>
  <div class="flex gap-3 flex-wrap"><button class="primary flex-1" :disabled="busy">{{ tr('Ürünü kaydet') }}</button><button type="button" @click="emit('cancel')" :disabled="busy">{{ tr('Vazgeç') }}</button></div>
</form>
</template>
