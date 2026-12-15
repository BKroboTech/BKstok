<script setup lang="ts">
import {tr} from './locale'

import {ref,shallowRef,onUnmounted} from 'vue'
import {Download} from '@lucide/vue'
type InstallEvent=Event & {prompt:()=>Promise<void>,userChoice:Promise<{outcome:string}>}
const prompt=shallowRef<InstallEvent>()
const installed=ref(matchMedia('(display-mode: standalone)').matches||(navigator as Navigator & {standalone?:boolean}).standalone)
const secure=window.isSecureContext
const help=ref(false)
function capturePrompt(e:Event){
  e.preventDefault()
  prompt.value=e as InstallEvent
}
function installedApp(){installed.value=true;prompt.value=undefined}
window.addEventListener('beforeinstallprompt',capturePrompt)
window.addEventListener('appinstalled',installedApp)
onUnmounted(()=>{
 window.removeEventListener('beforeinstallprompt',capturePrompt)
 window.removeEventListener('appinstalled',installedApp)
})
async function install(){
 const e=prompt.value
 if(!e){help.value=!help.value;return}
 prompt.value=undefined
 try{await e.prompt();installed.value=(await e.userChoice).outcome==='accepted'}
 catch{help.value=true}
}
</script>
<template>
<footer v-if="!installed" class="mx-auto mt-4 text-center max-w-md">
<button class="mx-auto px-4" @click="install" :aria-expanded="help"><Download :size="17"/>{{ tr('BKstok’u yükle') }}</button>
<p v-if="help&&!secure">{{ tr('Kurulum için güvenli HTTPS bağlantısı gerekir.') }}</p>
<p v-else-if="help">{{ tr('iPhone veya iPad’de Safari’nin Paylaş menüsünden Ana Ekrana Ekle’yi seçin. Android veya masaüstünde tarayıcı menüsünde uygulama yükleme seçeneğini arayın. Envanter erişimi için bağlantı gerekir.') }}</p>
</footer>
</template>
