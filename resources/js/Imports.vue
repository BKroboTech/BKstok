<script setup lang="ts">
import FilePicker from "./FilePicker.vue"
import {tr} from './locale'

import {computed,onMounted,ref} from 'vue'
import AiPanel from './AiPanel.vue'
import {api} from './api'
import {kinds,tracking,type Catalog} from './products'
type Suggestion={name:string,brand?:string,model?:string,mpn?:string,barcode?:string,category?:string,ocr_text?:string,attributes:{name:string,value:unknown,verification:string,unit?:string,source_ids?:string[]}[]}
type Review={image_matches?:number[],attachment_kinds:string[],id:string,state:string,updated_at:string,product_id?:number,accepted:number[],payload:{ai?:{task:string,provider:string,model:string,description?:string,tags:string[]},product:Suggestion,attachments:string[],transferred?:Record<string,string>,sources:{id:string,url?:string,description?:string,type?:string}[]}}
const props=defineProps<{path:string,catalog:Catalog}>()
const emit=defineEmits<{open:[number],close:[]}>()
const endpoint=props.path.slice(0,-9)+'/imports'
const rows=ref<Review[]>([]),row=ref<Review>(),p=computed(()=>row.value?.payload.product)
const picked=ref(''),attachmentNames:Record<string,string>={ai:tr('AI temsili'),photo:tr('Fotoğraf'),manufacturer:tr('Üretici'),other:tr('Diğer PDF'),manual:tr('Kılavuz'),datasheet:tr('Veri sayfası'),drawing:tr('Çizim'),diagram:tr('Şema')}
const busy=ref(false),message=ref(''),selected=ref<number[]>([]),category=ref<number>(),approved=ref(false)
const name=ref(''),kind=ref('asset'),track=ref('quantity'),unit=ref('adet')
const labels:Record<string,string>={pending:tr('İncele'),approved:tr('Taslak oluşturuldu'),cancelled:tr('İptal'),manufacturer:tr('Üretici'),label:tr('Etiket'),user:tr('Kullanıcı'),reference:tr('Referans'),ai_estimate:tr('AI tahmini'),conflicting:tr('Çelişkili'),unknown:tr('Doğrulanmamış')}
const norm=(v?:string)=>v?.trim().toLocaleLowerCase('tr')
const matches=computed(()=>props.catalog.items.filter(x=>row.value?.image_matches?.includes(x.id)||p.value&&(['name','mpn','barcode','model'] as const).some(k=>norm(x[k])&&norm(x[k])===norm(p.value?.[k]))))
async function load(){
 rows.value=await api(endpoint)
}
onMounted(()=>load().catch(()=>message.value=tr('İnceleme geçmişi alınamadı.')))
async function openAi(id:string){
 try{
 await load()
 const found=rows.value.find(r=>r.id===id)
 if(found)inspect(found)
 else message.value=tr('İnceleme kaydına erişilemiyor.')
 }catch{message.value=tr('Araştırma geçmişi alınamadı.')}
}
let requestId=''
function inspect(r:Review){
 picked.value='';row.value=r;selected.value=[...r.accepted];approved.value=false;requestId=crypto.randomUUID()
 const s=r.payload.product;name.value=s.name;track.value='quantity';unit.value='adet';kind.value='asset'
 const exact=props.catalog.categories.filter(c=>norm(c.name)===norm(s.category)||norm(c.path)===norm(s.category))
 category.value=exact.length===1?exact[0].id:undefined
 message.value=''
}
async function upload(input:HTMLInputElement){
 const files=Array.from(input.files||[]);input.value='';busy.value=true
 const results:string[]=[]
 try{
 for(const file of files){
 const data=new FormData();data.set('package',file)
 const res=await fetch(endpoint,{method:'POST',headers:{Accept:'application/json','X-CSRF-TOKEN':document.querySelector<HTMLElement>('#app')!.dataset.token!},body:data})
 const body=await res.json().catch(()=>({}))
 results.push(file.name+' · '+(res.ok?(body.repeat?tr('Önceden yüklendi'):tr('İncelemeye hazır')):(res.status===413?tr('Boyut sınırı aşıldı'):tr('Paket reddedildi'))))
 }
 await load()
 }catch{results.push(tr('Bağlantıyı kontrol edin.'))}
 finally{message.value=results.join(' • ');busy.value=false}
}
async function attach(e:Event){
 const review=row.value
 if(!review?.product_id||busy.value)return
 const form=e.currentTarget as HTMLFormElement
 const data=new FormData(form)
 data.set('review',review.id)
 data.set('kind',review.attachment_kinds[review.payload.attachments.indexOf(picked.value)])
 busy.value=true;message.value=''
 try{
   const response=await fetch(props.path.slice(0,-9)+'/media/product/'+review.product_id,{method:'POST',headers:{Accept:'application/json','X-CSRF-TOKEN':document.querySelector<HTMLElement>('#app')!.dataset.token!},body:data})
   if([419,423,428].includes(response.status))location.reload()
   if(!response.ok)throw Error(response.status===409?tr('Paket eşleşmedi veya ek zaten kayıtlı.'):response.status===403?tr('Yalnız yöneticiler taslak ürüne ek aktarabilir.'):tr('Paket, ek veya yükleme sınırını kontrol edin.'))
   const result=await response.json()
   review.payload.transferred={...review.payload.transferred,[picked.value]:result.id}
   form.reset();picked.value='';message.value=tr('Seçili ek taslağın medyasına kaydedildi.')
 }catch(err){message.value=err instanceof TypeError?tr('Bağlantıyı kontrol edin.'):(err as Error).message}
 finally{busy.value=false}
}
async function submit(cancel=false){
 if(!row.value||!p.value||busy.value)return
 busy.value=true;message.value=''
 try{
 if(cancel){await api(endpoint,'POST',{cancel:row.value.id});row.value=undefined;await load();return}
 const {brand,model,mpn,barcode}=p.value
 const reviewed=(key:string)=>p.value?.attributes.find((a,i)=>selected.value.includes(i)&&a.name===key&&a.verification==='user'&&typeof a.value==='string')?.value as string|undefined
 const tags=(reviewed('tags')||'').split(',').map(t=>t.trim()).filter(Boolean)
 const result=await api(props.path,'POST',{name:name.value,brand,model,mpn,barcode,kind:kind.value,tracking:track.value,unit:track.value==='measure'?unit.value:'adet',tags,description:reviewed('description'),category_id:category.value,status:'draft',approved:approved.value,selected:selected.value,import_id:row.value.id,request_id:requestId})
 emit('open',result.id)
 }catch(e){message.value=(e as Error).message}
 finally{busy.value=false}
}
</script>
<template>
<section class="grid gap-3 min-w-0 review">
<h1>{{ tr('AI Import') }}</h1>
<button :disabled="busy" @click="row?row=undefined:emit('close')">{{row?tr('Geçmişe dön'):tr('Ürün listesine dön')}}</button>
<p v-if="message" role="status">{{message}}</p>
<template v-if="!row">
<AiPanel :path="path.slice(0,-9)+'/ai'" @inspect="openAi"/>
<label>{{ tr('Ürün paketleri (.bkstok)') }}<FilePicker kind="pack"><input :aria-label="tr('Ürün paketleri (.bkstok)')" class="w-full min-w-0 text-xs" type="file" multiple accept=".bkstok" :disabled="busy" @change="upload($event.target as HTMLInputElement)"></FilePicker></label>
<p>{{ tr('Her paket ayrı incelenir. Yükleme ürün veya stok oluşturmaz.') }}</p>
<h2>{{ tr('İnceleme geçmişi') }}</h2>
<button v-for="r in rows" :key="r.id" :disabled="busy" @click="inspect(r)">{{r.payload.product.name}} · {{labels[r.state]}} · {{r.updated_at}}</button>
</template>
<template v-else-if="p">
<h2>{{p.name}} · {{labels[row.state]}}</h2>
<aside v-if="row.payload.ai" class="record">
<strong>{{ tr('AI önerisi ·') }} {{row.payload.ai.provider}} / {{row.payload.ai.model}}</strong>
<p>{{ tr('Kaynakları ve teknik değerleri doğrulayın. Öneriler otomatik kaydedilmez.') }}</p>
<p>{{row.payload.ai.description}}</p>
<p>{{row.payload.ai.tags.join(' · ')}}</p>
</aside>
<p>{{[p.brand,p.model,p.mpn,p.barcode,p.category].filter(Boolean).join(' · ')}}</p>
<details v-if="p.ocr_text"><summary>{{ tr('Paketin OCR metni') }}</summary>{{p.ocr_text}}</details>
<template v-if="row.payload.attachments.length">
<strong>{{ tr('Paket ekleri') }}</strong>
<p v-for="(file,i) in row.payload.attachments" :key="file">{{file}} · {{attachmentNames[row.attachment_kinds[i]]}} · {{row.payload.transferred?.[file]?tr('Aktarıldı'):tr('Aktarılmadı')}}</p>
<p v-if="row.state==='pending'">{{ tr('Ekler otomatik kaydedilmez. Taslağı oluşturduktan sonra yönetici olarak bu incelemeyi tekrar açabilirsiniz.') }}</p>
<form v-if="catalog.admin&&row.state==='approved'&&catalog.items.some(x=>x.id===row?.product_id&&x.status==='draft')" class="grid gap-2" @submit.prevent="attach">
<label>{{ tr('Onaylanan paket') }}<FilePicker kind="pack"><input :aria-label="tr('Onaylanan paket')" name="file" type="file" accept=".bkstok" required></FilePicker></label>
<label>{{ tr('Aktarılacak ek') }}<select name="attachment" v-model="picked" required><option disabled value="">{{ tr('Ek seçin') }}</option>
<option v-for="file in row.payload.attachments" :key="file" :disabled="!!row.payload.transferred?.[file]">{{file}}</option></select></label>
<label><input type="checkbox" :key="picked" name="confirmed" value="1" required> {{ tr('Dosyayı ve türünü kontrol ettim. Taslak ürünün medyasına eklenmesini onaylıyorum.') }}</label>
<button :disabled="busy||!picked">{{ tr('Seçili eki aktar') }}</button>
</form>
</template>
<template v-if="matches.length&&row.state==='pending'">
<strong>{{ tr('Olası eşleşmeler') }}</strong>
<button v-for="x in matches" :key="x.id" @click="emit('open',x.id)">{{x.code}} · {{x.name}} {{ tr('kartını aç') }}{{row.image_matches?.includes(x.id)?(' '+tr('· Birebir görsel eşleşmesi')):''}}</button>
<p>{{ tr('Devam ederseniz ayrı bir ürün taslağı oluşturulur.') }}</p>
</template>
<p v-for="s in row.payload.sources" :key="s.id">{{s.id}} · {{s.type||'URL'}} · <a v-if="s.url&&/^https?:\/\//i.test(s.url)" class="underline" :href="s.url" target="_blank" rel="noopener noreferrer">{{s.url}}</a><span v-else>{{s.description}}</span></p>
<p>{{ tr('Teknik alanlardan yalnızca kontrol ettiklerinizi seçin. Belirsiz değerler inceleme kaydında kalır.') }}</p>
<label v-for="(a,i) in p.attributes" :key="i" class="record">
<input type="checkbox" v-model="selected" :value="i" :disabled="busy||row.state!=='pending'||a.value==null||['unknown','conflicting','ai_estimate'].includes(a.verification)">
{{a.name}} · {{a.value??tr('Bilinmiyor')}} {{a.unit}} · {{labels[a.verification]}} {{a.source_ids?.join(', ')}}
</label>
<a v-if="row.product_id&&catalog.export&&row.accepted.length" :href="endpoint+'?export='+row.product_id+'&sources=1'" class="underline" download>{{ tr('Değişmemiş alanların kaynak açıklamaları ve bağlantılarıyla paketi indir') }}</a>
<button v-if="row.product_id" @click="emit('open',row.product_id)">{{ tr('Ürün kartını aç') }}</button>
<form v-if="row.state==='pending'" @submit.prevent="submit()" class="grid gap-3 min-w-0">
<label>{{ tr('Taslak adı') }}<input required v-model="name" maxlength="180"></label>
<label>{{ tr('Taslak kategorisi') }}<select required v-model="category"><option disabled :value="undefined">{{ tr('Kategori seçin') }}</option><option v-for="c in catalog.categories" :key="c.id" :value="c.id">{{c.path}}</option></select></label>
<label>{{ tr('Ürün türü') }}<select v-model="kind"><option v-for="(n,k) in kinds" :value="k" :key="k">{{n}}</option></select></label>
<label>{{ tr('Takip tipi') }}<select v-model="track"><option v-for="(n,k) in tracking" :value="k" :key="k">{{n}}</option></select></label>
<label v-if="track==='measure'">{{ tr('Ölçü birimi') }}<input required v-model="unit" maxlength="24"></label>
<label><input required type="checkbox" v-model="approved"> {{ tr('Ürün bilgilerini, eşleşmeleri ve seçili alanları kontrol ettim. Ayrı taslak oluşturmayı onaylıyorum.') }}</label>
<button class="primary" :disabled="busy||!approved">{{ tr('Taslak oluştur') }}</button>
<button type="button" :disabled="busy" @click="submit(true)">{{ tr('İçe aktarmayı iptal et') }}</button>
</form>
</template>
</section>
</template>
<style scoped>
.review{overflow-wrap:anywhere;grid-template-columns:minmax(0,1fr)}.review :is(label,input,button,select){max-width:var(--size-100pct);min-width:0;white-space:normal}
</style>
