<script setup lang="ts">
import SecurityEvents from './SecurityEvents.vue'
import {onMounted,ref} from 'vue'
import {api} from './api'
const cycles:Record<string,string>={daily:'Günlük',weekly:'Haftalık',monthly:'Aylık'}
const props=defineProps<{path:string,expanded:boolean}>()
type Monitor={paused:boolean,monitoring:boolean,threshold:number|null,capacity:boolean,last:{created_at:string,success:number}|null,missed:{cycle:string,date:string}[],expiredCount:number,expiredBytes:number,unlisted:number,used:number}
type Status={monitor:Monitor,missing:number,limit:number,originals:number,uploadLimit:number,used:number,archives:{cycle?:string,retain_until?:string,reference:string,created_at:string,bytes:number|null}[],history:{id:number,action:string,success:number,actor_id:number,created_at:string}[]}
const status=ref<Status>(),busy=ref(false),message=ref(''),action=ref('create'),reference=ref('')
const names:Record<string,string>={create:'Şifreli yedek oluştur',verify:'Yerel yedeği sına',upload:'Dosyadan geri yüklemeyi sına',download:'Şifreli yedeği indir',media:'Şifreli medya ZIP dosyasını indir'}
const size=(v:number)=>v>=1048576?(v/1048576).toLocaleString('tr',{maximumFractionDigits:2})+' MiB':(v/1024).toLocaleString('tr',{maximumFractionDigits:1})+' KiB'
async function refresh(){
 try{status.value=await api(props.path)}
 catch{status.value=undefined;message.value='Yedek geçmişi alınamadı.'}
}
onMounted(refresh)
async function configure(e:Event){
 if(busy.value)return
 const form=e.currentTarget as HTMLFormElement
 const body=new FormData(form)
 busy.value=true;message.value=''
 try{
   await api(props.path,'POST',{action:'monitor',current_password:body.get('monitor_password'),paused:body.has('paused'),warning_mib:body.get('warning_mib')||null})
   message.value='Yedek izleme ayarları kaydedildi.'
   await refresh()
 }catch(err){message.value=(err as Error).message}
 finally{busy.value=false;const input=form.querySelector<HTMLInputElement>('input[type=password]');if(input)input.value=''}
}
async function run(e:Event){
 if(busy.value)return
 const form=e.target as HTMLFormElement
 const body=new FormData(form)
 body.set('action',action.value)
 busy.value=true;message.value=''
 try{
 const file=body.get('archive')
 if(action.value==='upload'&&file instanceof File&&status.value&&file.size>status.value.uploadLimit)throw Error('Dosya yükleme sınırını aşıyor. En fazla '+size(status.value.uploadLimit)+' yüklenebilir.')
 const res=await fetch(props.path,{method:'POST',cache:'no-store',headers:{Accept:'application/json','X-CSRF-TOKEN':document.querySelector<HTMLElement>('#app')!.dataset.token!},body})
 if(!res.ok){
 if(action.value==='media'&&res.status===409)throw Error('Orijinal dosyalardan biri eksik veya bütünlük denetimi başarısız.')
 if(action.value==='media'&&res.status===503)throw Error('Sunucu AES-256 ZIP oluşturmayı desteklemiyor.')
 if(action.value==='media'&&res.status===422)throw Error('Medya dosyalarını, arşiv sınırını ve ayrı parola onayını kontrol edin.')
 if([419,423,428].includes(res.status))location.reload()
 throw Error(res.status===403?'Yetki veya hesap parolası doğrulanamadı.':res.status===429?'İstek sınırı aşıldı. Bir dakika bekleyin.':res.status===413?'Dosya sunucu sınırını aşıyor.':'İşlem başarısız. Parolaları, dosya boyutunu, sürümü ve envanteri kontrol edin.')
 }
 if(action.value==='download'||action.value==='media'){
 const a=document.createElement('a')
 a.href=URL.createObjectURL(await res.blob());a.download=action.value==='media'?'media.zip':reference.value+'.bksafe';a.click()
 setTimeout(()=>URL.revokeObjectURL(a.href),30000);message.value='İndirme başlatıldı.'
 }else{
 const result=await res.json()
 message.value=(action.value==='create'?'Şifreli yedek oluşturuldu.':'Yalıtılmış geri yükleme başarılı. '+result.products+' ürün. ')+ ' '+result.rows+' kayıt · '+result.files+' dosya'
 }
 }catch(err){message.value=(err as Error).message}
 finally{form.reset();reference.value='';await refresh();busy.value=false}
}
</script>
<template>
<section class="vault grid gap-3">
<template v-if="status">
<p v-if="status.monitor.paused" role="alert">Otomatik envanter yedekleri duraklatıldı.</p>
<p v-if="status.monitor.last&&!status.monitor.last.success" role="alert">Son otomatik yedekleme başarısız. Planı ve arşivleri kontrol edin.</p>
<p v-for="slot in status.monitor.missed" :key="slot.cycle" role="alert">{{cycles[slot.cycle]}} yedek bulunamadı · {{slot.date}}. Zamanlayıcıyı kontrol edin.</p>
<p v-if="status.monitor.capacity" role="alert">Yedek alanı uyarı eşiğine ulaşıldı · {{size(status.monitor.used)}}.</p>
<p v-if="status.monitor.unlisted" role="alert">{{status.monitor.unlisted}} arşiv dosyası başarılı yedek geçmişinde bulunmuyor.</p>
<p v-if="status.missing" role="alert">{{status.missing}} yedek dosyası eksik veya boş. Arşivleri kontrol edin.</p>
</template>
<p v-if="!status&&message&&!expanded" role="alert">{{message}}</p>
<template v-if="expanded">
<h2>Yerel envanter yedekleri</h2>
<p>Yedek parolasını arşivden ayrı saklayın. Parola kaybolursa içerik açılamaz. Deneme geçici bellekte yapılır ve mevcut envanteri değiştirmez.</p>
<p role="status" v-if="message">{{message}}</p>
<template v-if="status">
<strong>{{status.archives.length-status.missing}} yerel yedek · {{size(status.monitor.used)}} kullanılıyor</strong>
<p v-if="status.monitor.expiredCount">Saklama süresi dolan {{status.monitor.expiredCount}} arşiv · {{size(status.monitor.expiredBytes)}}. Dosyalar otomatik silinmez.</p>
<p v-if="status.monitor.last">Son otomatik deneme · {{status.monitor.last.created_at}} · {{status.monitor.last.success?'Başarılı':'Başarısız'}}</p>
<details>
<summary>Otomatik yedek yönetimi</summary>
<p>{{status.monitor.paused?'Duraklatıldı':status.monitor.monitoring?'Zaman takibi açık':'Zaman takibi başlamadı'}} · İstanbul saatiyle günlük 03.00, pazar ve ayın ilk günü 04.00.</p>
<p>Kaydettiğinizde zaman takibi başlar. Yedek almak için sunucuda ayrıca plan ve zamanlayıcı gerekir. Uyarılar rapor açıldığında gösterilir.</p>
<form class="grid gap-2" @submit.prevent="configure" :key="String(status.monitor.paused)+':'+status.monitor.threshold">
<label><input type="checkbox" name="paused" :checked="status.monitor.paused"> Otomatik yedekleri duraklat</label>
<label>Alan uyarı eşiği (MiB, isteğe bağlı)<input name="warning_mib" type="number" min="1" max="1048576" :value="status.monitor.threshold??''"></label>
<label>İzleme için mevcut parola<input name="monitor_password" type="password" autocomplete="current-password" required></label>
<button :disabled="busy">İzleme ayarlarını kaydet</button>
</form>
</details>
<p>Tek arşiv sınırı {{size(status.limit)}} · PHP dosya yükleme üst sınırı {{size(status.uploadLimit)}}</p>
<p>Orijinal medya {{size(status.originals)}}. Arşiv ayrıca kayıtları ve önizlemeleri içerir.</p>
<p role="alert" v-if="status.originals>=status.limit">Orijinal medya tek başına arşiv sınırına ulaştı. Bu envanter için tam yerel arşiv oluşturulamaz.</p>
<label>Yedek işlemi<select v-model="action" :disabled="busy" @change="message='';reference=''">
<option v-for="(label,k) in names" :key="k" :value="k">{{label}}</option>
</select></label>
<form :key="action" @submit.prevent="run">
<fieldset class="grid gap-3" :disabled="busy">
<label v-if="action==='verify'||action==='download'">Yedek seçin<select name="reference" v-model="reference" required><option value="">Tarih ve boyut</option>
<option v-for="a in status.archives" :key="a.reference" :value="a.reference" :disabled="!a.bytes">{{a.cycle?cycles[a.cycle]+' · en az '+a.retain_until+' tarihine kadar':'Manuel'}} · {{a.created_at}} · {{a.bytes?size(a.bytes):'Dosya yok'}} · {{a.reference.slice(0,6)}}</option></select></label>
<label v-if="action==='upload'">Şifreli arşiv<input type="file" accept=".bksafe" name="archive" required></label>
<label>Hesap parolası<input required type="password" autocomplete="current-password" name="current_password"></label>
<template v-if="action==='media'">
<p>Tüm orijinaller ve sürümler dahil edilir. Belgeler ve fotoğraf konumları özel bilgi içerebilir. AES-256 destekleyen bir arşiv uygulaması gerekir. En fazla 1.000 dosya ve 32 MiB.</p>
<label><input type="checkbox" required name="confirmed" value="1"> Seçili envanterin tüm medyasını indirmeyi onaylıyorum.</label>
</template>
<label v-if="action!=='download'">Arşiv parolası (en az 16 karakter)<input required type="password" autocomplete="new-password" name="backup_password" minlength="16"></label>
<label v-if="action==='create'||action==='media'">Arşiv parolasını tekrarlayın<input required type="password" autocomplete="new-password" name="confirmation" minlength="16"></label>
<label v-if="action==='verify'||action==='upload'"><input type="checkbox" required name="confirmed" value="1"> Yalıtılmış geri yükleme denemesini onaylıyorum.</label>
<button class="primary">{{names[action]}}</button>
</fieldset>
</form>
<SecurityEvents :events="status.history" :who="id=>'#'+id"/>
</template>
</template>
</section>
</template>
<style scoped>
.vault,.vault fieldset{grid-template-columns:minmax(0,1fr)}.vault :is(input,select,label,button,fieldset){min-width:0;max-width:100%;white-space:normal}
</style>
