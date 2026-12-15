<script setup lang="ts">
import {tr,language} from './locale'

import {ref,onMounted,watch} from 'vue'
import SecurityEvents from './SecurityEvents.vue'
import {api} from './api'
import {ShieldCheck,Lock,ChevronLeft} from '@lucide/vue'
const props=defineProps<{locked:boolean,mustChange:boolean,covered:boolean}>()
defineEmits(['close'])
const events=ref<{action:string,success:number,created_at:string}[]>([])
const trusted=ref<{key:string,label:string,at:string,current:boolean}[]>([])
const devices=ref<{agent:string,key:string,current:boolean,at:number}[]>([])
const remaining=ref(0),codes=ref<string[]>([]),sheet=ref<HTMLDialogElement>()
watch(()=>props.covered,hidden=>{
  if(hidden)sheet.value?.close()
  else if(codes.value.length)sheet.value?.showModal()
},{flush:'post'})
function finish(){codes.value=[];location.replace('/')}
const otp=ref(false),pinSet=ref(false),secret=ref(''),message=ref(''),busy=ref(false)
const password=ref(''),current=ref(''),pin=ref(''),code=ref('')
onMounted(async()=>{
  if(props.locked||props.mustChange)return
  try{
    const data=await api('/api/account')
    remaining.value=data.remaining
    otp.value=data.otp
    pinSet.value=data.pin
    trusted.value=data.trusted
    devices.value=data.devices
    events.value=data.events
  }catch(e){message.value=(e as Error).message}
})
async function submit(action:string,key?:string){
  if(busy.value)return
  busy.value=true
  message.value=''
  try{
    const result=await api('/api/account','POST',{action,key,current_password:current.value,
      password:action==='password'?password.value:undefined,code:code.value,pin:pin.value})
    if(result?.codes){
      document.querySelector<HTMLElement>('#app')!.dataset.token=result.token
      codes.value=result.codes
      current.value=code.value=secret.value=''
      if(!props.covered)sheet.value?.showModal()
    }
    else if(action==='setup')secret.value=result.secret
    else if(action==='pin'){pinSet.value=true;message.value=tr('Bu oturumun PIN kodu kaydedildi.');pin.value='';current.value=''}
    else if(action==='untrust'){
      if(trusted.value.find(d=>d.key===key)?.current)return location.replace('/')
      trusted.value=trusted.value.filter(d=>d.key!==key)
      current.value=''
      message.value=tr('Cihazın güveni kaldırıldı.')
    }
    else if(action==='terminate'){devices.value=devices.value.filter(d=>d.key!==key);current.value=''}
    else location.reload()
  }catch(e){message.value=(e as Error).message}finally{busy.value=false}
}
</script>
<template>
<div class="identity grid gap-4">
  <button v-if="!locked&&!mustChange" @click="$emit('close')" class="justify-self-start"><ChevronLeft/>{{ tr('Envanterler') }}</button>
  <dialog ref="sheet" class="m-auto max-w-full rounded-xl p-4 backdrop:bg-black/60" aria-labelledby="codes-title" @cancel.prevent>
    <h2 id="codes-title">{{ tr('Tek kullanımlık kurtarma kodları') }}</h2>
    <p>{{ tr('Her kod yalnız bir kez kullanılabilir. Kodlar tekrar gösterilmez. Doğrulama cihazınızdan ayrı, güvenli bir yerde saklayın.') }}</p>
    <ul class="my-4 grid gap-2"><li v-for="item in codes" :key="item"><code class="break-all">{{item}}</code></li></ul>
    <button class="primary" @click="finish">{{ tr('Kodları sakladım') }}</button>
  </dialog>
  <h1 class="flex items-center gap-2"><ShieldCheck/>{{locked?tr('Oturum kilitli'):tr('Hesap güvenliği')}}</h1>
  <p role="status">{{message}}</p>
  <form v-if="locked" class="grid gap-4" @submit.prevent="submit('unlock')">
    <label>{{ tr('6 haneli PIN') }}<input type="password" autocomplete="off" inputmode="numeric" pattern="[0-9]{6}" v-model="pin" required></label>
    <button class="primary" :disabled="busy">{{ tr('Kilidi aç') }}</button>
  </form>
  <template v-else>
    <p v-if="mustChange">{{ tr('Devam etmek için geçici parolanızı değiştirin.') }}</p>
    <label>{{ tr('Mevcut parola') }}<input type="password" v-model="current" autocomplete="current-password"></label>
    <small>{{ tr('Değişiklik yapmak için yukarıya mevcut parolanızı girin.') }}</small>
    <form class="grid gap-3" @submit.prevent="submit('password')">
      <label>{{ tr('Yeni parola · en az 12 karakter') }}<input type="password" v-model="password" autocomplete="new-password" required minlength="12"></label>
      <button class="primary" :disabled="busy">{{ tr('Parolayı değiştir') }}</button>
    </form>
    <template v-if="!mustChange">
      <details><summary>{{ tr('İki aşamalı doğrulama ·') }} {{otp?tr('Açık'):tr('Kapalı')}}</summary>
        <button v-if="!otp&&!secret" @click="submit('setup')">{{ tr('Kurulumu başlat') }}</button>
        <template v-if="secret"><p>{{ tr('Bu anahtarı doğrulama uygulamanıza ekleyin. Kimseyle paylaşmayın.') }}</p><code class="break-all">{{secret}}</code></template>
        <p v-if="otp">{{ tr('Kalan kurtarma kodu sayısı') }} {{remaining}}{{ tr('. Yenilemek için parolanızı ve güncel uygulama kodunu girin. Eski liste ve diğer oturumlar iptal edilir.') }}</p>
        <form v-if="otp||secret" @submit.prevent="submit(otp?'renew':'enable')">
          <label>{{ tr('Uygulama kodu') }}<input v-model="code" inputmode="numeric" pattern="[0-9]{6}" autocomplete="one-time-code" required></label>
          <button v-if="otp" type="button" class="primary" :disabled="busy||!current||code.length!==6" @click="submit('renew')">{{ tr('Kurtarma kodlarını yenile') }}</button>
          <button v-if="otp" type="button" :disabled="busy" @click="submit('disable')">{{ tr('Doğrulamayı kapat') }}</button>
          <button v-else type="submit" :disabled="busy">{{ tr('Doğrulamayı etkinleştir') }}</button>
        </form>
      </details>
      <details><summary>{{ tr('Hızlı kilit') }}</summary>
        <p>{{ tr('PIN yalnızca bu oturum için geçerlidir. Unutursanız çıkış yapıp yeniden giriş yapın.') }}</p>
        <form @submit.prevent="submit('pin')">
          <label>{{ tr('Yeni PIN') }}<input v-model="pin" type="password" inputmode="numeric" pattern="[0-9]{6}" autocomplete="off" required></label>
          <button :disabled="busy">{{ tr('PIN kaydet') }}</button>
        </form>
        <button v-if="pinSet" @click="submit('lock')"><Lock/>{{ tr('Şimdi kilitle') }}</button>
      </details>
      <details><summary>{{ tr('Güvenilir cihazlar ·') }} {{trusted.length}}</summary>
        <p>{{ tr('Güven tarayıcı profiline özeldir. Kaldırmak için yukarıya mevcut parolanı gir. Bu cihazı kaldırırsan oturumun kapanır.') }}</p>
        <p v-if="!trusted.length">{{ tr('Güvenilir cihaz yok.') }}</p>
        <div v-for="d in trusted" :key="d.key" class="member">
          <div><strong>{{d.label}} {{d.current?'· Bu cihaz':''}}</strong><p>{{ tr('Son açılış ·') }} {{d.at}}</p></div>
          <button type="button" :disabled="busy" @click="submit('untrust',d.key)">{{ tr('Güveni kaldır') }}</button>
        </div>
      </details>
      <SecurityEvents personal :events="events"/>
      <details><summary>{{ tr('Oturumlar ·') }} {{devices.length}}</summary>
        <div v-for="d in devices" :key="d.key" class="member">
          <div class="wrap-anywhere min-w-0"><strong>{{d.current?tr('Bu cihaz'):tr('Diğer oturum')}}</strong>
            <p>{{new Date(d.at*1000).toLocaleString(language)}}</p><small>{{d.agent}}</small></div>
          <button v-if="!d.current" :disabled="busy" @click="submit('terminate',d.key)">{{ tr('Sonlandır') }}</button>
        </div>
      </details>
    </template>
  </template>
</div>
</template>
