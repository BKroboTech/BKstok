<script setup lang="ts">
import FilePicker from "./FilePicker.vue"
import {tr} from './locale'

import {computed,ref,watch} from 'vue'
import {api} from './api'
type Entry={copies?:number,purchase_id?:number,id:string,series:string,revision:number,featured:boolean|number,mime:string,kind:string,name?:string,description?:string,source?:string,sha256?:string,created_at:string}
type Gallery={files:Entry[],admin:boolean,edit:boolean,gd:boolean,heic:boolean}
const props=defineProps<{base:string,purchases?:{id:number,supplier:string,purchased_on:string,invoice?:string}[],record:number,devices?:{id:number,code:string}[],location?:boolean}>()
const purchase=ref(0)
const device=ref(0),gallery=ref<Gallery>(),busy=ref(false),message=ref(''),preview=ref<Entry>()
const path=computed(()=>props.base+'/media/'+(device.value?'device/'+device.value:(props.location?'location/':'product/')+props.record))
const kinds:Record<string,string>={photo:tr('Fotoğraf'),manufacturer:tr('Üretici'),label:tr('Etiket'),serial:tr('Seri'),port:'Port',damage:tr('Hasar'),package:tr('Ambalaj'),ai:tr('AI temsili'),datasheet:tr('Veri sayfası'),manual:tr('Kılavuz'),drawing:tr('Çizim'),diagram:tr('Şema'),invoice:tr('Fatura'),warranty:tr('Garanti'),calibration:tr('Kalibrasyon'),test:'Test',service:tr('Servis'),compliance:tr('Uygunluk'),other:tr('Diğer PDF'),text:tr('Teknik metin (TXT)'),cad:tr('CAD modeli (STEP)')}
const files=ref<File[]>([]),kind=ref('photo'),previous=ref(''),source=ref(''),description=ref('')
const rotation=ref(0),brightness=ref(0),contrast=ref(0),crop=ref(false)
const current=computed(()=>gallery.value?.files.filter(f=>!gallery.value?.files.some(g=>g.series===f.series&&g.revision>f.revision)))
async function load(){
 busy.value=true
 try{gallery.value=await api(path.value)}
 catch{gallery.value=undefined;message.value=tr('Medya listesi alınamadı.')}
 finally{busy.value=false}
}
watch(path,()=>{purchase.value=0;files.value=[];previous.value=source.value=description.value=message.value='';kind.value='photo';preview.value=gallery.value=undefined;load()},{immediate:true})
function pick(list:FileList|null){
 if(!list||busy.value)return
 purchase.value=0
 files.value=Array.from(list)
 if(!previous.value){
   const ext=files.value[0]?.name.split('.').pop()?.toLowerCase()
   kind.value=ext==='pdf'?'other':ext==='txt'?'text':ext==='step'||ext==='stp'?'cad':'photo'
 }
 message.value=''
}
function paste(event:ClipboardEvent){
 const list=event.clipboardData?.files
 if(!list?.length||!Array.from(list).every(f=>['image/jpeg','image/png','image/webp'].includes(f.type)))return
 event.preventDefault()
 pick(list)
}
async function upload(){
 busy.value=true;message.value=''
 const count=files.value.length
 try{
 while(files.value.length){
 const data=new FormData()
 data.set('file',files.value[0])
 if(!previous.value&&purchase.value&&!device.value&&['invoice','warranty'].includes(kind.value))data.set('purchase_id',String(purchase.value))
 for(const [k,v] of Object.entries({kind:kind.value,previous:previous.value,source:source.value,description:description.value,rotation:rotation.value,brightness:brightness.value,contrast:contrast.value,crop:Number(crop.value)}))data.set(k,String(v))
 const res=await fetch(path.value,{method:'POST',body:data,headers:{Accept:'application/json','X-CSRF-TOKEN':document.querySelector<HTMLElement>('#app')!.dataset.token!}})
 if(!res.ok){
 const error=await res.json().catch(()=>({}))
 throw Error(res.status===413?tr('Dosya sunucu sınırını aşıyor.'):([409,422].includes(res.status)&&error.message||tr('Yükleme başarısız. Dosyayı ve yetkinizi kontrol edin.')))
 }
 files.value.shift()
 }
 previous.value='';message.value=count+' dosya kaydedildi.'
 }catch(e){message.value=(count-files.value.length)+' dosya kaydedildi. '+(e as Error).message}
 finally{await load()}
}
async function feature(id:string){
 busy.value=true
 try{await api(path.value,'POST',{featured:id});await load()}
 catch{message.value=tr('Ana görsel değiştirilemedi.')}
 finally{busy.value=false}
}
</script>
<template>
<section class="media grid gap-3 min-w-0">
<label v-if="devices?.length">{{ tr('Medya kaydı') }}<select v-model="device" :disabled="busy"><option :value="0">{{ tr('Ürün') }}</option><option v-for="d in devices" :key="d.id" :value="d.id">{{d.code}}</option></select></label>
<p role="status" v-if="message">{{message}}</p>
<template v-if="gallery">
<form v-if="gallery.edit" class="grid gap-3 min-w-0" @submit.prevent="upload" @paste="paste" @dragover.prevent @drop.prevent="pick($event.dataTransfer?.files??null)">
<fieldset :disabled="busy" class="grid gap-3 min-w-0">
<p v-if="!gallery.gd">{{ tr('Görsel yükleme için sunucuda GD ve WebP gerekli.') }}</p>
<label class="rounded-xl border border-dashed p-3">{{ tr('Dosyaları bırakın veya seçin') }}
<FilePicker kind="file"><input type="file" :aria-label="tr('Medya dosyaları')" :multiple="!previous" :accept="'image/jpeg,image/png,image/webp,application/pdf'+(gallery.admin?',.txt,.step,.stp':'')+(gallery.heic?',.heic,.heif':'')" @change="pick(($event.target as HTMLInputElement).files);($event.target as HTMLInputElement).value=''"></FilePicker></label>
<div class="rounded-xl border border-dashed p-3" tabindex="0" role="group" :aria-label="tr('Panodan görsel ekleme')">{{ tr('Görsel yapıştırmak için bu alana odaklanıp Ctrl+V veya ⌘+V kullanın.') }}</div>
<p v-if="gallery.admin">{{ tr('TXT ve STEP belgeleri yalnız yöneticiye açıktır. Aynı türdeki dosyaları birlikte seçin.') }}</p>
<label>{{ tr('Kamera') }}<FilePicker kind="camera"><input :aria-label="tr('Kamera')" type="file" accept="image/*" capture="environment" @change="pick(($event.target as HTMLInputElement).files);($event.target as HTMLInputElement).value=''"></FilePicker></label>
<p v-if="!gallery.heic">{{ tr('HEIC desteği yok. JPEG, PNG veya WebP kullanın.') }}</p>
<label>{{ tr('Dosya sürümü') }}<select v-model="previous" @change="kind=current?.find(f=>f.id===previous)?.kind||'photo'"><option value="">{{ tr('Yeni kayıt') }}</option><option v-for="f in current" :key="f.id" :value="f.id">{{f.name||kinds[f.kind]+' '+f.id.slice(0,6)}} · v{{f.revision}}</option></select></label>
<label>{{ tr('Medya türü') }}<select v-model="kind" :disabled="!!previous"><template v-for="(name,key) in kinds" :key="key"><option v-if="gallery.admin||!['invoice','warranty','text','cad'].includes(String(key))" :value="key">{{name}}</option></template></select></label>
<label v-if="gallery.admin&&!device&&!previous&&purchases?.length&&['invoice','warranty'].includes(kind)">{{ tr('İlgili satın alma') }}
<select v-model="purchase"><option :value="0">{{ tr('Yalnızca ürüne bağla') }}</option><option v-for="a in purchases" :key="a.id" :value="a.id">#{{a.id}} · {{a.purchased_on}} · {{a.supplier}} {{a.invoice}}</option></select></label>
<label>{{ tr('Kaynak URL') }}<input type="url" maxlength="1000" v-model="source"></label>
<label>{{ tr('Açıklama') }}<input maxlength="500" v-model="description"></label>
<details v-if="!['text','cad'].includes(kind)"><summary>{{ tr('Katalog görselini düzenle') }}</summary>
<label>{{ tr('Döndür') }}<select v-model="rotation"><option v-for="n in [0,90,180,270]" :value="n" :key="n">{{n}}°</option></select></label>
<label>{{ tr('Parlaklık') }} {{brightness}}<input type="range" min="-80" max="80" v-model.number="brightness"></label>
<label>{{ tr('Kontrast') }} {{contrast}}<input type="range" min="-60" max="60" v-model.number="contrast"></label>
<label><input type="checkbox" v-model="crop"> {{ tr('Ortadan kare kırp') }}</label>
</details>
<p v-for="(f,i) in files" :key="i">{{f.name}} · {{Math.ceil(f.size/1024)}} KB</p>
<button class="primary" :disabled="!files.length||!!previous&&files.length!==1">{{ tr('Dosyaları yükle') }}</button>
</fieldset>
</form>
<p v-if="!gallery.files.length">{{ tr('Henüz medya yok.') }}</p>
<div v-if="preview"><button @click="preview=undefined">{{ tr('Önizlemeyi kapat') }}</button>
<iframe v-if="preview.mime==='application/pdf'" :title="tr('PDF önizleme')" class="w-full h-96" :src="path+'/'+preview.id+'/pdf'"></iframe>
<img v-else :src="path+'/'+preview.id+'/1024'" :alt="kinds[preview.kind]"></div>
<div class="grid gap-3 sm:grid-cols-2">
<article class="record min-w-0 grid gap-2" v-for="f in gallery.files" :key="f.id">
<strong>{{f.featured?(tr('Ana görsel ·')+' '):''}}{{kinds[f.kind]}} · v{{f.revision}}</strong>
<p v-if="(f.copies??0)>1">{{ tr('Aynı içerik bu envanterde') }} {{f.copies}} {{ tr('ayrı dosya serisinde bulunuyor.') }}</p>
<button v-if="f.mime.startsWith('image/')||f.mime==='application/pdf'" @click="preview=f"><img v-if="f.mime!=='application/pdf'" loading="lazy" width="128" :src="path+'/'+f.id+'/256'" :alt="kinds[f.kind]">{{ tr('Önizle') }}</button>
<p v-if="f.purchase_id">{{ tr('Satın alma #') }}{{f.purchase_id}} · {{purchases?.find(a=>a.id===f.purchase_id)?.supplier}}</p>
<p>{{f.name}} {{f.description}}</p><small>{{f.created_at}} {{f.source}}</small>
<details v-if="f.sha256"><summary>SHA-256</summary>{{f.sha256}}</details>
<button v-if="gallery.edit&&!f.featured&&f.mime.startsWith('image/')" :disabled="busy" @click="feature(f.id)">{{ tr('Ana görsel yap') }}</button>
<a v-if="gallery.admin&&!device&&!location&&!f.purchase_id&&['ai','photo','manufacturer','datasheet','manual','drawing','diagram'].includes(f.kind)" :href="base+'/imports?export='+record+'&media='+f.id" download>{{ tr('Ürünü bu') }} {{f.mime==='application/pdf'?tr('orijinal PDF'):tr('1024 px görsel')}} {{ tr('ile indir (.bkstok)') }}</a>
<a v-if="gallery.admin" :href="path+'/'+f.id+'/original'" :download="f.name">{{ tr('Orijinali indir') }}</a>
</article>
</div>
</template>
</section>
</template>
<style scoped>
.media{overflow-wrap:anywhere}.media :is(input,select,fieldset,label,button){min-width:0;max-width:var(--size-100pct)}.media summary,.media a{cursor:pointer;text-decoration:underline}
</style>
