<script setup lang="ts">
import {tr} from './locale'

import {ref,computed,onMounted,onUnmounted,watch} from 'vue'
import {api} from './api'
type Profile={task:string,provider:string,model:string,enabled:boolean,ready:boolean,revision:string,daily:number,monthly:number,estimate:number,budget:number,today:number,month:number,spent:number}
type Status={tasks:Record<string,string>,admin:boolean,switches:Record<string,boolean>,settings:Profile[],history:{task:string,provider:string,model:string,request_id:string,created_at:string,state:string,estimate:number,input_tokens?:number,output_tokens?:number,review_id?:string}[]}
const props=defineProps<{path:string}>()
const emit=defineEmits<{inspect:[string]}>()
const data=ref<Status>(),busy=ref(false),task=ref('specs'),provider=ref('ollama'),text=ref(''),message=ref('')
const consent=ref(false),paid=ref(false),image=ref<File>(),preview=ref('')
const draft=ref<{image:string,settings:{brightness:number,contrast:number}}>()
const profile=computed(()=>data.value?.settings.find(s=>s.task===task.value))
const vision=computed(()=>['ocr','identify','catalog'].includes(task.value))
const money=(n:number)=>(n/100).toFixed(2)+' USD'
const states:Record<string,string>={completed:tr('İncelemeye hazır'),failed:tr('Başarısız'),running:tr('İşleniyor')}
let requestId=''
function reset(){draft.value=undefined;consent.value=paid.value=false;requestId=''}
function clearPhoto(){if(preview.value)URL.revokeObjectURL(preview.value);preview.value='';image.value=undefined}
onUnmounted(clearPhoto)
watch(task,()=>{reset();clearPhoto();message.value='';provider.value=profile.value?.provider||(task.value==='research'?'openai':'ollama')})
watch(text,reset)
watch(()=>profile.value?.revision,reset)
function photo(input:HTMLInputElement){
 clearPhoto();reset();image.value=input.files?.[0]
 if(image.value)preview.value=URL.createObjectURL(image.value)
}
async function load(){
 data.value=await api(props.path)
 provider.value=profile.value?.provider||(task.value==='research'?'openai':'ollama')
}
onMounted(()=>load().catch(()=>message.value=tr('AI ayarları alınamadı.')))
async function run(event:Event,configure=false){
 if(busy.value)return
 busy.value=true;message.value=''
 const form=event.target as HTMLFormElement
 const body=new FormData(form)
 body.set('action',configure?'configure':'run');body.set('task',task.value)
 if(configure){
 body.set('provider',provider.value)
 body.set('enabled',body.has('enabled')?'1':'0')
 if(provider.value==='ollama'){body.set('estimate','0');body.set('budget','0')}
 }else{
 if(!requestId)requestId=crypto.randomUUID()
 body.set('text',text.value);body.set('revision',profile.value!.revision);body.set('request_id',requestId)
 body.set('consent',consent.value?'1':'0');body.set('paid_consent',paid.value?'1':'0')
 if(image.value)body.set('photo',image.value)
 }
 try{
 const res=await fetch(props.path,{method:'POST',headers:{Accept:'application/json','X-CSRF-TOKEN':document.querySelector<HTMLElement>('#app')!.dataset.token!},body})
 if([419,423,428].includes(res.status))location.reload()
 if(res.status===502){reset();throw Error(tr('Yanıt işlenemedi. Yeniden onay yeni bir çağrı ve maliyet oluşturabilir.'))}
 if(!res.ok)throw Error(res.status===429?tr('Kullanım veya harcama sınırına ulaşıldı.'):res.status===409?tr('Ayarlar değişti veya sağlayıcı kapalı. Ekranı yenileyin.'):tr('İzin, parola ve alanları kontrol edin.'))
 if(configure){message.value=tr('Görev ayarları kaydedildi.');reset()}
 else{
 const result=await res.json();reset()
 if(result.image && task.value==='catalog'){draft.value=result;return}
 if(result.review_id){clearPhoto();text.value='';emit('inspect',result.review_id);return}
 message.value=states[result.state]
 }
 }catch(e){message.value=e instanceof TypeError?tr('Bağlantı kesildi. Yeniden göndermeden önce geçmişi kontrol edin.'):(e as Error).message}
 finally{
 if(configure)form.querySelectorAll<HTMLInputElement>('input[type=password]').forEach(el=>el.value='')
 try{await load()}catch{message.value=tr('Geçmiş alınamadı.')}busy.value=false
 }
}
</script>
<template>
<details class="ai">
<summary>{{ tr('AI araştırması ve sağlayıcı ayarları') }}</summary>
<p role="status" v-if="message">{{message}}</p>
<fieldset v-if="data" :disabled="busy" class="grid gap-3 mt-3">
<label>{{ tr('AI görevi') }}<select v-model="task"><option v-for="(name,k) in data.tasks" :key="k" :value="k">{{name}}</option></select></label>
<details v-if="data.admin">
<summary>{{ tr('Görevi yapılandır') }}</summary>
<form class="grid gap-2" :key="task+profile?.revision" @submit.prevent="run($event,true)">
<label>{{ tr('Sağlayıcı') }}<select v-model="provider"><option value="ollama" v-if="task!=='research'">Ollama</option><option value="openai">OpenAI</option></select></label>
<p>{{ tr('Sunucu izni ·') }} {{data.switches[provider]?tr('Açık'):tr('Kapalı')}}</p>
<label>{{ tr('Model kimliği') }}<input name="model" required maxlength="100" :value="profile?.model"></label>
<label>{{ tr('Günlük çağrı sınırı') }}<input type="number" min="1" max="1000" name="daily" required :value="profile?.daily??5"></label>
<label>{{ tr('Aylık çağrı sınırı') }}<input type="number" min="1" max="30000" name="monthly" required :value="profile?.monthly??30"></label>
<template v-if="provider==='openai'">
<label>{{ tr('Çağrı başına tahmin (ABD senti)') }}<input name="estimate" type="number" min="1" required :value="profile?.estimate||''"></label>
<label>{{ tr('Aylık tahmini bütçe (ABD senti)') }}<input name="budget" type="number" min="1" required :value="profile?.budget||''"></label>
<label>{{ tr('API anahtarı') }}<input name="api_key" type="password" autocomplete="new-password"></label>
<p>{{ tr('Etkin OpenAI ayarında boş bırakırsanız mevcut anahtar korunur. Görevi kapatmak veya sağlayıcıyı değiştirmek kayıtlı anahtarı siler.') }}</p>
</template>
<label><input name="enabled" type="checkbox" :checked="!!profile?.enabled"> {{ tr('Görevi etkinleştir') }}</label>
<label>{{ tr('Hesap parolası') }}<input name="current_password" type="password" required autocomplete="current-password"></label>
<button>{{ tr('Ayarları kaydet') }}</button>
</form>
</details>
<p v-if="task==='catalog'">{{ tr('Model parlaklık ve kontrast önerir. Sunucu fotoğrafın tamamını koruyarak kare WebP hazırlar. Önizleme ürüne otomatik eklenmez.') }}</p>
<p v-if="!profile?.ready">{{ tr('Bu görev için AI çağrısı kapalı. Dosyadan içe aktarma kullanılabilir.') }}</p>
<form v-else class="grid gap-2" :key="task" @submit.prevent="run($event)">
<strong>{{profile.provider}} · {{profile.model}}</strong>
<p>{{ tr('Bugün') }} {{profile.today}} / {{profile.daily}} {{ tr('· Bu ay') }} {{profile.month}} / {{profile.monthly}}</p>
<p v-if="profile.provider==='openai'">{{ tr('Tahmini kullanım') }} {{money(profile.spent)}} / {{money(profile.budget)}}{{ tr('. Tahmin gerçek faturayı sınırlamaz.') }}</p>
<label>{{ tr('Gönderilecek metin') }}<textarea :required="!vision" maxlength="2500" v-model="text"/></label>
<label v-if="vision">{{ tr('Ürün görseli') }}<input type="file" required accept="image/jpeg,image/png,image/webp" @change="photo($event.target as HTMLInputElement)"></label>
<img v-if="preview" :src="preview" width="160" :alt="tr('Seçilen görsel')">
<p>{{ tr('Kişisel bilgi, konum ve seri numarasını çıkarın. Görsel 1024 piksel WebP olarak gönderilir.') }} {{task==='research'?tr('Arama sorguları harici web hizmetlerine iletilebilir.'):''}}</p>
<label><input type="checkbox" v-model="consent" required> {{ tr('Seçtiğim verilerin') }} {{profile.provider}} {{ tr('sağlayıcısına gönderilmesini onaylıyorum.') }}</label>
<label v-if="profile.provider==='openai'"><input type="checkbox" required v-model="paid"> {{ tr('Ücretli çağrıyı onaylıyorum. Tahmin') }} {{money(profile.estimate)}}.</label>
<button class="primary" :disabled="!consent||(profile.provider==='openai'&&!paid)">{{ tr('AI taslağı hazırla') }}</button>
</form>
<article v-if="draft" class="record">
<strong>{{ tr('Katalog taslağı · AI destekli') }}</strong>
<img :src="'data:image/webp;base64,'+draft.image" width="420" :alt="tr('Düzenlenmiş katalog taslağı')">
<p>{{ tr('Parlaklık') }} {{draft.settings.brightness}} {{ tr('· Kontrast') }} {{draft.settings.contrast}}</p>
<p>{{ tr('Renkleri ve etiketi kontrol edin. Ürüne eklerken AI temsili türünü seçin.') }}</p>
<a class="underline" :href="'data:image/webp;base64,'+draft.image" download="bkstok-ai.webp">{{ tr('Onayla ve indir') }}</a>
<button type="button" @click="draft=undefined">{{ tr('Taslağı kapat') }}</button>
</article>
<details><summary>{{ tr('Kullanım geçmişim') }}</summary>
<article v-for="h in data.history" :key="h.request_id" class="record">
<p>{{h.created_at}} · {{data.tasks[h.task]}} · {{h.provider}} / {{h.model}}</p>
<p>{{states[h.state]}} · {{money(h.estimate)}} {{ tr('tahmini · Girdi') }} {{h.input_tokens??'—'}} {{ tr('/ çıktı') }} {{h.output_tokens??'—'}} token</p>
<button v-if="h.review_id" @click="emit('inspect',h.review_id)">{{ tr('İncele') }}</button>
</article>
</details>
</fieldset>
</details>
</template>
<style scoped>
.ai :is(fieldset,form,label,input,select,textarea,button){min-width:0;max-width:100%;white-space:normal}.ai .grid{grid-template-columns:minmax(0,1fr)}
</style>
