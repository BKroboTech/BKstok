<script setup lang="ts">
import {tr,language,languages,changeLanguage} from './locale'

import Overview from './Overview.vue'
import About from './About.vue'
import {Info} from '@lucide/vue'
import {version} from '../../package.json'
const about=ref<InstanceType<typeof About>>()
import {Home,Menu,Package,Plus,Ellipsis,ArrowRightLeft,ChartColumn} from '@lucide/vue'
import {computed,ref, onMounted} from 'vue'
import {Sun, Moon, Monitor, ArrowRight, Boxes, LogOut, UserRound, LockKeyhole} from '@lucide/vue'
import InstallApp from './InstallApp.vue'
import Reports from './Reports.vue'
import Stock from './Stock.vue'
import Products from './Products.vue'
import Structure from './Structure.vue'
import {Warehouse} from '@lucide/vue'
import Members from './Members.vue'
import Security from './Security.vue'
import {api} from './api'
import {Users,ShieldCheck} from '@lucide/vue'
const props = defineProps<{token:string,user:string,locked:boolean,mustChange:boolean}>()
type Inventory={id:number,workspace_id:number,name:string,role:string,abilities?:string}
const selected=ref<Inventory>()
const reports=ref<Inventory>()
const stock=ref<Inventory>()
const products=ref<Inventory>()
const structure=ref<Inventory>()
const security=ref(props.locked||props.mustChange)
const resetToken=new URLSearchParams(location.hash.slice(1)).get('reset')
if(resetToken)history.replaceState(null,'','/')
async function reset(event:Event){
  const form=new FormData(event.currentTarget as HTMLFormElement)
  busy.value=true
  try{
    await api('/reset','POST',{token:resetToken,...Object.fromEntries(form)})
    location.replace('/')
  }catch{message.value=tr('Bağlantı veya bilgiler geçersiz. E-postayı ve parolayı kontrol edin.')}
  finally{busy.value=false}
}
const offline=ref(!navigator.onLine)
const exitError=ref('')
function reload(){location.replace('/')}
function signalSession(){
  try{localStorage.setItem('bk-session',crypto.randomUUID())}catch{}
}
async function logout(){
  if(busy.value)return
  busy.value=true
  try{
    const response=await fetch('/logout',{method:'POST',headers:{Accept:'application/json','X-CSRF-TOKEN':props.token},cache:'no-store'})
    if(response.status===419)return reload()
    if(response.status!==204&&response.status!==401)throw Error()
    sessionStorage.removeItem('bk-tab')
    signalSession()
    document.querySelector('#app')?.replaceChildren()
    reload()
  }catch{exitError.value=tr('Çıkış doğrulanamadı. Bağlantıyı kontrol edip tekrar deneyin.');busy.value=false}
}
window.addEventListener('offline',()=>{offline.value=true})
window.addEventListener('online',()=>{if(offline.value)reload()})
const lightLabel={tr:'Açık',en:'Light',de:'Hell'}[language]
const themes = [{name:'Sistem',icon:Monitor},{name:'Açık',icon:Sun},{name:'Koyu',icon:Moon}]
const theme = ref(localStorage.getItem('bk-theme') || 'Sistem')
function select(name:string) {
  theme.value=name
  localStorage.setItem('bk-theme',name)
}
const inventories = ref<Inventory[]>([])
const index=ref(0),collapsed=ref(false),more=ref(false)
const current=computed(()=>inventories.value[index.value])
const ready=computed(()=>!!current.value&&!offline.value&&!props.locked&&!props.mustChange&&!resetToken)
const canReport=computed(()=>current.value?.role==='admin'||(current.value?.role==='operator'&&current.value.abilities?.includes('report')))
const home=computed(()=>!security.value&&!products.value&&!reports.value&&!structure.value&&!selected.value&&!stock.value)
const initial=ref<number>(),adding=ref(false)
function go(page:string,id?:number){
  if(!ready.value)return
  more.value=false
  security.value=page==='security'
  products.value=page==='products'?current.value:undefined
  structure.value=page==='storage'?current.value:undefined
  stock.value=page==='stock'?current.value:undefined
  reports.value=page==='reports'?current.value:undefined
  selected.value=page==='members'?current.value:undefined
  initial.value=id
  adding.value=page==='products'&&id===0
  window.scrollTo(0,0)
}
const message = ref('')
const busy = ref(false)
const labels:Record<string,string> = {admin:tr('Yönetici'),operator:tr('Operatör'),viewer:tr('İzleyici')}
onMounted(async()=>{
  if (!props.user||security.value||resetToken||offline.value) return
  message.value=tr('Envanterler yükleniyor…')
  try {
    const res=await fetch('/api/inventories',{headers:{Accept:'application/json'},cache:'no-store'})
    if (res.status===401) return location.reload()
    if (!res.ok) throw Error()
    inventories.value=await res.json()
    message.value=inventories.value.length?'':tr('Henüz size bir envanter atanmadı.')
  } catch {message.value=tr('Envanterler yüklenemedi. Sayfayı yenileyin.')}
})
// Check remote revocation while a trusted session stays visible.
if(props.user && !props.locked && !props.mustChange && document.querySelector<HTMLElement>('#app')?.dataset.pending!=='1'){
  window.setInterval(async()=>{
    if(document.hidden||offline.value||covered.value||busy.value)return
    try{
      const res=await fetch('/api/inventories',{cache:'no-store',headers:{Accept:'application/json'}})
      if(res.status===401 || (res.ok && JSON.stringify(await res.json())!==JSON.stringify(inventories.value)))reload()
    }catch{}
  },60000)
}
const covered=ref(false),resumeError=ref(false)
let probe:AbortController|undefined
function shield(){
  probe?.abort()
  covered.value=true
  resumeError.value=false
}
async function resume(){
  if(document.hidden||!covered.value)return
  if(!props.user||props.locked||props.mustChange||offline.value||resetToken){
    covered.value=false
    return
  }
  probe?.abort()
  const request=new AbortController()
  probe=request
  resumeError.value=false
  const timeout=window.setTimeout(()=>request.abort(),10000)
  try{
    const response=await fetch('/api/inventories',{cache:'no-store',redirect:'error',signal:request.signal,
      headers:{Accept:'application/json','X-BK-Resume':'1','X-CSRF-TOKEN':document.querySelector<HTMLElement>('#app')!.dataset.token||props.token}})
    if(document.hidden||probe!==request)return
    if([401,403,419,423,428].includes(response.status))return reload()
    if(!response.ok)throw Error()
    const latest=await response.json()
    if(document.hidden||probe!==request)return
    if(JSON.stringify(latest)!==JSON.stringify(inventories.value))return reload()
    covered.value=false
  }catch{
    if(probe===request&&!document.hidden)resumeError.value=true
  }finally{clearTimeout(timeout)}
}
document.addEventListener('visibilitychange',()=>{if(document.hidden)shield();else void resume()})
window.addEventListener('offline',()=>{probe?.abort();if(!document.hidden)covered.value=false})
const trust=ref(false)
const recovering=ref(false),replacement=ref(''),loginToken=ref(props.token)
async function login(event:Event){
  if(busy.value)return
  message.value=''
  const body=new FormData(event.currentTarget as HTMLFormElement)
  busy.value=true
  try {
    const res=await fetch('/login',{method:'POST',body,headers:{Accept:'application/json','X-BK-Tab':'1'}})
    if(res.status===202){
      const data=await res.json()
      replacement.value=data.secret
      loginToken.value=data.token
      return
    }
    if(res.ok){
      const data=await res.json()
      sessionStorage.setItem('bk-tab',data.proof)
      signalSession()
      return location.reload()
    }
    message.value=res.status===429?tr('Çok fazla deneme. Bir dakika bekleyin.'):res.status===419?tr('Oturum süresi doldu. Sayfayı yenileyin.'):tr('Kullanıcı adı, parola veya doğrulama kodunu kontrol edin.')
  } catch {message.value=tr('Sunucuya bağlanılamadı.')}
  finally {busy.value=false}
}
</script>
<template>
<div v-if="covered" class="page grid place-items-center" :data-theme="theme">
  <section role="status" class="m-4">
    <h1>BKstok</h1>
    <p>{{resumeError?tr('Oturum doğrulanamadı. Bağlantınızı kontrol edin.'):tr('Oturum kontrol ediliyor…')}}</p>
    <button v-if="resumeError" class="primary px-4 mt-4" @click="resume">{{ tr('Tekrar kontrol et') }}</button>
  </section>
</div>
<div v-show="!covered" :inert="covered" class="page" @keydown.esc="more=false" :class="{workspace:ready,collapsed}" :data-theme="theme">
  <header class="flex items-center justify-between p-4 sm:px-10">
    <div class="brand"><img src="/icons/icon-192.png?v=28" width="44" height="44" alt=""><span><b>BK</b>stok</span></div>
    <button v-if="ready" class="collapse-menu" :aria-label="tr('Yan menüyü daralt veya genişlet')" :aria-expanded="!collapsed" @click="collapsed=!collapsed"><Menu/></button>
    <strong v-if="ready" class="greeting">{{ tr('İyi günler,') }} <span>{{user}}</span></strong>
    <select class="bk-language" aria-label="Dil · Language · Sprache" :value="language" @change="changeLanguage">
      <option v-for="(name,code) in languages" :key="code" :value="code" :title="name" :lang="code">{{ code.toUpperCase() }}</option>
    </select>
    <nav :aria-label="tr('Tema')" class="flex rounded-2xl">
      <button v-for="t in themes" :key="t.name" :aria-label="t.name==='Açık'?lightLabel:tr(t.name)" :title="t.name==='Açık'?lightLabel:tr(t.name)" :aria-pressed="theme===t.name" @click="select(t.name)"><component :is="t.icon" :size="18"/></button>
    </nav>
  </header>
  <nav v-if="ready" class="rail" :aria-label="tr('Ana menü')">
    <button :aria-current="home?'page':undefined" @click="go('home')" :aria-label="tr('Ana Sayfa')"><Home/><span>{{ tr('Ana Sayfa') }}</span></button>
    <button :aria-current="products?'page':undefined" @click="go('products')" :aria-label="tr('Envanter')"><Package/><span>{{ tr('Envanter') }}</span></button>
    <button v-if="current.role==='admin'||(current.role==='operator'&&current.abilities?.includes('product.create'))" class="create" :aria-label="tr('Ürün ekle')" @click="go('products',0)"><Plus/><span>{{ tr('Ürün ekle') }}</span></button>
    <button :aria-current="structure?'page':undefined" @click="go('storage')" :aria-label="tr('Depolama')"><Warehouse/><span>{{ tr('Depolama') }}</span></button>
    <button class="wide" :aria-current="stock?'page':undefined" :aria-label="tr('Stok işlemleri')" @click="go('stock')"><ArrowRightLeft/><span>{{ tr('Stok işlemleri') }}</span></button>
    <button v-if="canReport" class="wide" :aria-current="reports?'page':undefined" :aria-label="tr('Envanter raporları')" @click="go('reports')"><ChartColumn/><span>{{ tr('Raporlar') }}</span></button>
    <button class="wide" :aria-current="security?'page':undefined" :aria-label="tr('Ayarlar')" @click="go('security')"><ShieldCheck/><span>{{ tr('Ayarlar') }}</span></button>
    <button class="wide" :aria-label="tr('Hakkında')+' · v'+version" @click="about?.open()"><Info/><span>{{tr('Hakkında')}} <small>v{{version}}</small></span></button>
    <div class="wide profile"><b>{{user.slice(0,2).toLocaleUpperCase('tr')}}</b><div>{{user}}<small>{{labels[current.role]}}</small></div></div>
    <button class="mobile" :aria-expanded="more" @click="more=!more"><Ellipsis/><span>{{ tr('Diğer') }}</span></button>
  </nav>
  <main class="mx-auto px-4 pb-12" :class="user?'max-w-3xl':'max-w-[460px]'">
    <section v-if="offline">
      <h1>{{ tr('Bağlantı yok') }}</h1>
      <p>{{ tr('Envanter erişimi durduruldu. Yeniden bağlandığınızda oturum kontrol edilecek.') }}</p>
      <button class="primary px-4 mt-4" @click="reload">{{ tr('Yeniden dene') }}</button>
    </section>
    <section v-else-if="resetToken" class="identity">
      <h1>{{ tr('Parolayı yenile') }}</h1>
      <form class="grid gap-4" @submit.prevent="reset">
        <label>{{ tr('E-posta') }}<input name="email" type="email" required></label>
        <label>{{ tr('Yeni parola · en az 12 karakter') }}<input name="password" type="password" minlength="12" autocomplete="new-password" required></label>
        <button class="primary" :disabled="busy">{{ tr('Parolayı yenile') }}</button>
        <p role="alert">{{message}}</p>
      </form>
    </section>
    <section v-else-if="!user">
      <img src="/icons/icon-192.png?v=28" width="76" height="76" alt="" class="mb-6">
      <h1>{{ tr('Hesabınıza giriş yapın') }}</h1>
      <p>{{ tr('Envanterlerinize erişmek için bilgilerinizi girin.') }}</p>
      <form @submit.prevent="login" method="post" action="/login" class="grid gap-5 mt-7">
        <input type="hidden" name="_token" :value="loginToken">
        <label>{{ tr('Kullanıcı adı') }}<span><UserRound/><input name="username" required maxlength="64" autocomplete="username"></span></label>
        <label>{{ tr('Parola') }}<span><LockKeyhole/><input name="password" required type="password" autocomplete="current-password"></span></label>
        <template v-if="recovering">
          <input type="hidden" name="recovery" :value="replacement?'confirm':'start'">
          <label>{{ tr('Kurtarma kodu') }}<span><input name="recovery_code" type="password" required maxlength="35" autocomplete="off"></span></label>
          <template v-if="replacement">
            <p>{{ tr('Bu anahtarı yeni doğrulama uygulamanıza ekleyin. 10 dakika içinde doğrulayınca eski cihaz anahtarı ve diğer oturumlar iptal edilir.') }}</p>
            <code class="break-all">{{replacement}}</code>
            <label>{{ tr('Yeni cihaz kodu') }}<span><input name="code" required inputmode="numeric" pattern="[0-9]{6}" autocomplete="one-time-code"></span></label>
          </template>
        </template>
        <label v-else>{{ tr('İki aşamalı doğrulama kodu (etkinse)') }}<span><input name="code" inputmode="numeric" pattern="[0-9]{6}" autocomplete="one-time-code"></span></label>
        <div v-if="!recovering" class="grid gap-2">
          <label class="flex items-center gap-2"><input v-model="trust" type="checkbox" name="trust" value="1" style="width:1.1rem;height:1.1rem">{{ tr('Bu cihaza güven') }}</label>
          <label v-if="trust">{{ tr('Cihaz adı') }}<input name="device_label" required maxlength="64" pattern=".*\S.*" :placeholder="tr('Örn. Ev bilgisayarım')"></label>
          <small>{{trust?tr('Bu tarayıcıda parola ve doğrulama kodu sorulmaz. Ortak cihazlarda seçmeyin.'):tr('Yeni açılışta parola gerekir. Aynı sekmede yenileme oturumu korur.')}}</small>
        </div>
        <button class="primary" :disabled="busy">{{busy?tr('Bekleyin…'):recovering?(replacement?tr('Cihazı doğrula ve giriş yap'):tr('Yeni cihaz kur')):tr('Giriş yap')}}<ArrowRight :size="19"/></button>
      </form>
      <button type="button" class="mt-4 underline" :disabled="busy" @click="recovering=!recovering;replacement='';message=''">{{recovering?tr('Normal girişe dön'):tr('Doğrulama cihazımı kaybettim')}}</button>
      <p role="alert" v-if="message">{{message}}</p>
    </section>
    <section v-else :class="{dashboard:ready&&home}">
      <p v-if="exitError" role="alert">{{exitError}}</p>
      <form @submit.prevent="logout" method="post" action="/logout" class="session flex justify-between items-center gap-3 mb-3">
        <input type="hidden" name="_token" :value="token"><strong class="truncate">{{ready?current.name:user}}</strong><small v-if="ready">{{labels[current.role]}}</small>
        <button class="px-3"><LogOut :size="18"/>{{ tr('Çıkış') }}</button>
      </form>
      <button v-if="ready&&more" class="veil" :aria-label="tr('Menüyü kapat')" @click="more=false"></button>
      <div v-if="ready && (home||more)" class="shortcuts" :data-heading="tr('Hızlı işlemler')" :class="{sheet:more}">
        <button @click="go('products')"><Boxes/>{{ tr('Ürünler') }}</button>
        <button @click="go('stock')"><ArrowRightLeft/>{{ tr('Stok') }}</button>
        <button v-if="canReport" @click="go('reports')"><ChartColumn/>{{ tr('Raporlar') }}</button>
        <button v-if="current.role==='admin'" @click="go('members')"><Users/>{{ tr('Kullanıcılar') }}</button>
        <button @click="go('security')"><ShieldCheck/>{{ tr('Hesap güvenliği') }}</button>
        <button v-if="more" @click="about?.open()"><Info/>{{tr('Hakkında')}} · v{{version}}</button>
      </div>
      <Security v-if="security" :covered="covered" :locked="locked" :must-change="mustChange" @close="security=false"/>
      <Reports v-else-if="reports" :title="reports.name" :path="'/api/workspaces/'+reports.workspace_id+'/inventories/'+reports.id" @close="reports=undefined"/>
      <Stock v-else-if="stock" :title="stock.name" :path="'/api/workspaces/'+stock.workspace_id+'/inventories/'+stock.id+'/stock'" @close="stock=undefined"/>
      <Products v-else-if="products" :key="initial??-1" :initial="initial" :adding="adding" :title="products.name" :path="'/api/workspaces/'+products.workspace_id+'/inventories/'+products.id+'/products'" @close="products=undefined"/>
      <Structure v-else-if="structure" :initial="initial" :admin="structure.role==='admin'" :title="structure.name" :path="'/api/workspaces/'+structure.workspace_id+'/inventories/'+structure.id" @close="structure=undefined"/>
      <Members v-else-if="selected" :user="user" :title="selected.name" :path="'/api/workspaces/'+selected.workspace_id+'/inventories/'+selected.id+'/members'" @close="selected=undefined"/>
      <template v-else>
      <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <h1>{{ tr('Envanterlerim') }}</h1>
        <select v-if="inventories.length>1" v-model="index" :aria-label="tr('Envanter seç')" class="max-w-full">
          <option v-for="(item,i) in inventories" :key="item.workspace_id+'-'+item.id" :value="i">{{item.name}} · {{labels[item.role]}}</option>
        </select>
        <button v-if="!ready" @click="security=true">{{ tr('Hesap güvenliği') }}</button>
      </div>
      <p v-if="message" role="status">{{message}}</p>
      <Overview v-if="ready" :key="index" :base="'/api/workspaces/'+current.workspace_id+'/inventories/'+current.id" @open="go('products',$event)" @storage="go('storage',$event)" @stock="go('stock')"/>
      </template>
    </section>
    <InstallApp v-if="!offline&&!resetToken"/>
    <button v-if="!ready&&!offline" class="mx-auto text-sm" @click="about?.open()"><Info :size="17"/> {{tr('Hakkında')}} · v{{version}}</button>
  </main>
  <About v-if="!covered&&!offline" ref="about"/>
</div>
</template>
