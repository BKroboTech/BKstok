
import {tr,language} from './locale'
import {createApp} from 'vue'
import '@fontsource/poppins/latin-ext-400.css'
import '@fontsource/poppins/latin-400.css'
import '@fontsource/poppins/latin-600.css'
import '@fontsource/poppins/latin-ext-600.css'
import '@fontsource/poppins/latin-800.css'
import '../css/app.css'
import '../css/workspace.css'
import App from './App.vue'

const root = document.querySelector<HTMLElement>('#app')!
async function start(){
if(root.dataset.pending==='1'){
  const nav=performance.getEntriesByType('navigation')[0] as PerformanceNavigationTiming|undefined
  const proof=nav?.type==='reload'?sessionStorage.getItem('bk-tab'):null
  const response=await fetch('/tab/open',{method:'POST',cache:'no-store',
    headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':root.dataset.token!},
    body:JSON.stringify({proof})})
  if(!response.ok)throw Error()
  const data=await response.json()
  root.dataset.user=data.user||''
  root.dataset.token=data.token
  root.dataset.change=data.change?'1':'0'
  root.dataset.locked=data.locked?'1':'0'
  if(!data.user){
    sessionStorage.removeItem('bk-tab')
    localStorage.setItem('bk-session',crypto.randomUUID())
  }
}
createApp(App, {token: root.dataset.token, user: root.dataset.user,locked: root.dataset.locked==='1',mustChange: root.dataset.change==='1'}).mount(root)

if(import.meta.env.PROD && window.isSecureContext && 'serviceWorker' in navigator){
  navigator.serviceWorker.register('/sw.js?lang='+language,{scope:'/',updateViaCache:'none'}).catch(()=>{
    console.warn(tr('BKstok çevrimdışı bağlantı ekranı etkinleştirilemedi.'))
  })
}
if(root.dataset.user){
  window.addEventListener('offline',()=>{
    root.removeAttribute('data-user')
    root.removeAttribute('data-token')
  })
  const refresh=()=>{
    root.replaceChildren()
    if(!sessionStorage.getItem('bk-tab')||root.dataset.pending!=='1')location.replace('/')
    else root.textContent=tr('Oturum değişti. Sayfayı yenileyin.')
  }
  window.addEventListener('storage',e=>{if(e.key==='bk-session')refresh()})
  window.addEventListener('pagehide',()=>{root.hidden=true})
  window.addEventListener('pageshow',e=>{if(e.persisted)location.replace('/')})
}
}
start().catch(()=>{root.textContent=tr('Oturum doğrulanamadı. Sayfayı yenileyin.')})
