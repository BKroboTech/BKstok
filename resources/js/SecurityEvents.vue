<script setup lang="ts">
import {computed,ref} from 'vue'
import {ShieldCheck,ShieldAlert} from '@lucide/vue'
type Entry={action:string,success:boolean|number,created_at:string,actor_id?:number}
const props=defineProps<{events:Entry[],personal?:boolean,who?:(id:number)=>string}>()
const failed=ref(false)
const failures=computed(()=>props.events.filter(e=>!e.success))
const labels:Record<string,string>={
  trust:'Cihaza güvenildi',untrust:'Cihaz güveni kaldırıldı',trusted_login:'Güvenilir cihazla giriş',
  login:'Oturum açma',logout:'Oturumu kapatma',reset:'Parola sıfırlama',password:'Parola değişikliği',
  renew:'Kurtarma kodlarını yenileme',recover_start:'Cihaz kurtarma başvurusu',recover:'Doğrulama cihazını değiştirme',
  setup:'İki aşamalı doğrulama kurulumu',enable:'İki aşamalı doğrulamayı açma',disable:'İki aşamalı doğrulamayı kapatma',
  pin:'PIN ayarlama',lock:'Hızlı kilit',unlock:'Kilit açma',terminate:'Cihaz oturumunu sonlandırma',
  report:'Rapor görüntüleme',report_export:'Rapor indirme',vault_monitor:'Yedek izleme ayarları',vault_auto:'Otomatik yedek ve geri yükleme testi',vault_create:'Yedek oluşturma',vault_upload:'Yüklenen arşivi sınama',
  vault_media:'Medya ZIP dışa aktarımı',vault_download:'Yedek indirme',vault_verify:'Yedek doğrulama',vault_history:'Yedek geçmişi',ai_configure:'AI ayarları',
  access_denied:'Erişim reddedildi',table_import:'Tablodan aktarım',media_original:'Orijinal dosya isteği',inventory_rename:'Envanter adı değişikliği'
}
</script>
<template>
<details class="security-events">
  <summary><ShieldCheck :size="18"/>{{personal?'Hesap olaylarım':'Envanter güvenlik olayları'}}</summary>
  <p>Son {{events.length}} kayıt · {{failures.length}} başarısız</p>
  <label class="flex items-center gap-2 my-3"><input type="checkbox" v-model="failed">Yalnız başarısız işlemler</label>
  <p v-if="!(failed?failures:events).length">Gösterilecek olay yok.</p>
  <ol>
    <li v-for="(e,i) in failed?failures:events" :key="i">
      <strong>{{labels[e.action]||'Diğer işlem'}}</strong>
      <span :class="{failure:!e.success}"><component :is="e.success?ShieldCheck:ShieldAlert" :size="16"/>{{e.success?'Başarılı':'Başarısız'}}</span>
      <small>{{e.created_at}} {{who&&e.actor_id?' · '+who(e.actor_id):''}}</small>
    </li>
  </ol>
</details>
</template>
<style scoped>
.security-events{min-width:0;overflow-wrap:anywhere}
ol{max-height:400px;overflow:auto}
li{display:flex;align-items:center;flex-wrap:wrap;gap:4px 10px;padding:10px 0;border-top:1px solid var(--edge);font-size:14px}
small{width:100%;color:var(--muted)}
span{display:flex;align-items:center;gap:4px;font-weight:600;font-size:12px;color:var(--accent)}
.failure{color:light-dark(#a21b1b,#ffaaaa)}
</style>
