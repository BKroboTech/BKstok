<script setup lang="ts">
import {onMounted,ref} from 'vue'
import {UserPlus,Users,History,ChevronLeft} from '@lucide/vue'
import SecurityEvents from './SecurityEvents.vue'
import {api} from './api'
const props=defineProps<{path:string,user:string,title:string}>()
defineEmits(['close'])
type Member={devices?:{id:number,label:string}[],user_id:number,name:string,username:string,role:string,state:string,abilities:string[],grants:string[],last_login?:string}
type Entry={id:number,actor_id:number,subject_id:number,action:string,created_at:string,changes:string}
const members=ref<Member[]>([]),events=ref<Entry[]>([]),edit=ref<Member>(),message=ref(''),pending=ref(false)
const roles:Record<string,string>={admin:'Yönetici',operator:'Operatör',viewer:'İzleyici'}
const states:Record<string,string>={active:'Aktif',inactive:'Pasif',locked:'Kilitli'}
const actions:Record<string,string>={'product.create':'Ürün ekleme','product.edit':'Ürün düzenleme','stock.in':'Giriş','stock.out':'Çıkış','stock.transfer':'Transfer','stock.consume':'Sarf','stock.count':'Sayım',ai:'Yapay zekâ',report:'Rapor',export:'Dışa aktar'}
const matrix={...actions,members:'Üye yönetimi',rename:'Envanter adını değiştirme'}
const security=ref<{actor_id:number,created_at:string,action:string,success:number}[]>([])
const verbs:Record<string,string>={device:'Cihazın bu envantere erişimi kaldırıldı',create:'Üye oluşturuldu',edit:'Yetki güncellendi',revoke:'Erişim sonlandırıldı',reset:'Sıfırlama bağlantısı gönderildi'}
const who=(id:number)=>members.value.find(m=>m.user_id===id)?.username||'#'+id
async function refresh(){
  try{
    const data=await api(props.path)
    members.value=data.people
    events.value=data.history
    security.value=data.security
  }catch(e){members.value=[];events.value=[];security.value=[];message.value=(e as Error).message}
}
onMounted(refresh)
function open(person?:Member){
  message.value=''
  edit.value=person?{...person,abilities:[...person.abilities]}:{user_id:0,name:'',username:'',role:'viewer',state:'active',abilities:[],grants:[]}
}
async function save(action:string,form?:HTMLFormElement,device?:number){
  const person=edit.value
  if(!person||pending.value)return
  if(action!=='edit'&&!confirm(verbs[action]+' olarak kaydedilecek. Devam edilsin mi?'))return
  pending.value=true
  try{
    const data=form?Object.fromEntries(new FormData(form)):{}
    const id=person.user_id
    await api(props.path+(id?'/'+id:''),id?'PATCH':'POST',
      {action,device,...data,role:person.role,state:person.state,abilities:person.abilities})
    edit.value=undefined
    message.value=verbs[id?action:'create']
    await refresh()
  }catch(e){message.value=(e as Error).message}finally{pending.value=false}
}
</script>
<template>
<div class="identity">
  <button @click="$emit('close')"><ChevronLeft/>Envanterler</button>
  <p class="wrap-anywhere">{{title}}</p>
  <div class="flex flex-wrap justify-between items-center gap-3 my-4">
    <h1 class="flex items-center gap-2"><Users/> Kullanıcılar</h1>
    <button v-if="!edit" class="primary" @click="open()"><UserPlus :size="18"/>Kullanıcı ekle</button>
  </div>
  <p role="status">{{message}}</p>
  <form v-if="edit" class="grid gap-4" @submit.prevent="save('edit',$event.currentTarget as HTMLFormElement)">
    <strong v-if="edit.user_id">{{edit.name}} · {{edit.username}}</strong>
    <template v-else>
      <label>Ad soyad<input name="name" required maxlength="100"></label>
      <label>Kullanıcı adı<input name="username" pattern="[a-zA-Z0-9._\-]{3,64}" required autocomplete="off"></label>
      <label>E-posta<input type="email" name="email" required></label>
      <label>Geçici parola · en az 12 karakter<input type="password" name="password" minlength="12" required autocomplete="new-password"></label>
      <p>Parolayı güvenli bir kanaldan iletin. İlk girişte değiştirilmesi gerekir.</p>
    </template>
    <label>Rol<select v-model="edit.role"><option v-for="(label,key) in roles" :key="key" :value="key">{{label}}</option></select></label>
    <label>Üyelik<select v-model="edit.state"><option v-for="(label,key) in states" :key="key" :value="key">{{label}}</option></select></label>
    <fieldset v-if="edit.role==='operator'" class="grid sm:grid-cols-2"><legend>İşlem izinleri</legend>
      <label v-for="(label,key) in actions" :key="key" class="flex items-center gap-2"><input type="checkbox" :value="key" v-model="edit.abilities">{{label}}</label>
    </fieldset>
    <p>Rol veya durum değişikliği bu envantere yeniden giriş gerektirir.</p>
    <div class="flex flex-wrap gap-2"><button class="primary" :disabled="pending">Kaydet</button><button type="button" @click="edit=undefined">Vazgeç</button></div>
    <div v-if="edit.user_id" class="grid sm:grid-cols-2 gap-2 border-t pt-4">
      <div v-for="d in edit.devices" :key="d.id" class="member">
          <strong>{{d.label}}</strong>
          <button type="button" :disabled="pending" @click="save('device',undefined,d.id)">Bu cihazın envanter erişimini kaldır</button>
        </div>
        <button type="button" :disabled="pending" @click="save('reset')">Parola bağlantısı gönder</button>
      <button type="button" :disabled="pending" @click="save('revoke')">Bu envanterde oturumları sonlandır</button>
    </div>
  </form>
  <template v-else>
    <div v-for="m in members" :key="m.user_id" class="member">
      <div class="min-w-0 wrap-anywhere"><strong>{{m.name}}</strong> · {{m.username}}
        <p>{{roles[m.role]}} · {{states[m.state]}}</p><small>Son giriş · {{m.last_login||'Henüz yok'}}</small>
      </div>
      <button v-if="m.username!==user" @click="open(m)">Düzenle</button><small v-else>Siz</small>
    </div>
    <details class="mt-6">
      <summary>Yetki matrisi</summary>
      <p>Üyelikte tanımlı işlem izinleri gösterilir. Kategori ve konum erişimi ayrıca denetlenir. Rapor indirmek için rapor ve dışa aktarma izinleri birlikte gerekir.</p>
      <div class="overflow-x-auto" tabindex="0">
        <table class="w-full text-left text-sm">
          <thead><tr><th>İşlem</th><th v-for="m in members" :key="m.user_id">{{m.username}}</th></tr></thead>
          <tbody><tr v-for="(label,key) in matrix" :key="key"><th>{{label}}</th>
            <td v-for="m in members" :key="m.user_id">{{m.grants.includes(String(key))?'İzinli':'Yok'}}</td>
          </tr></tbody>
        </table>
      </div>
    </details>
    <SecurityEvents :events="security" :who="who"/>
    <details class="mt-6"><summary><History :size="18"/> Son 30 işlem</summary>
      <p v-if="!events.length">Henüz kayıt yok.</p>
      <p v-for="e in events" :key="e.id">{{e.created_at}} · {{who(e.actor_id)}} → {{who(e.subject_id)}} · {{verbs[e.action]}}</p>
    </details>
  </template>
</div>
</template>
<style scoped>
td,th{padding:9px 12px;border-bottom:1px solid var(--edge);white-space:nowrap}
thead th{background:var(--soft)}
</style>
