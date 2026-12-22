<script setup lang="ts">
import {tr} from './locale'

import {computed,ref} from 'vue'
import {ShieldCheck,ShieldAlert} from '@lucide/vue'
type Entry={action:string,success:boolean|number,created_at:string,actor_id?:number}
const props=defineProps<{events:Entry[],personal?:boolean,who?:(id:number)=>string}>()
const failed=ref(false)
const failures=computed(()=>props.events.filter(e=>!e.success))
const labels:Record<string,string>={
  trust:tr('Cihaza güvenildi'),untrust:tr('Cihaz güveni kaldırıldı'),trusted_login:tr('Güvenilir cihazla giriş'),
  login:tr('Oturum açma'),logout:tr('Oturumu kapatma'),reset:tr('Parola sıfırlama'),password:tr('Parola değişikliği'),
  renew:tr('Kurtarma kodlarını yenileme'),recover_start:tr('Cihaz kurtarma başvurusu'),recover:tr('Doğrulama cihazını değiştirme'),
  setup:tr('İki aşamalı doğrulama kurulumu'),enable:tr('İki aşamalı doğrulamayı açma'),disable:tr('İki aşamalı doğrulamayı kapatma'),
  pin:tr('PIN ayarlama'),lock:tr('Hızlı kilit'),unlock:tr('Kilit açma'),terminate:tr('Cihaz oturumunu sonlandırma'),
  report:tr('Rapor görüntüleme'),report_export:tr('Rapor indirme'),vault_monitor:tr('Yedek izleme ayarları'),vault_auto:tr('Otomatik yedek ve geri yükleme testi'),vault_create:tr('Yedek oluşturma'),vault_upload:tr('Yüklenen arşivi sınama'),
  vault_media:tr('Medya ZIP dışa aktarımı'),vault_download:tr('Yedek indirme'),vault_verify:tr('Yedek doğrulama'),vault_history:tr('Yedek geçmişi'),ai_configure:tr('AI ayarları'),
  access_denied:tr('Erişim reddedildi'),table_import:tr('Tablodan aktarım'),media_original:tr('Orijinal dosya isteği'),inventory_rename:tr('Envanter adı değişikliği')
}
</script>
<template>
<details class="security-events">
  <summary><ShieldCheck :size="18"/>{{personal?tr('Hesap olaylarım'):tr('Envanter güvenlik olayları')}}</summary>
  <p>{{ tr('Son') }} {{events.length}} {{ tr('kayıt ·') }} {{failures.length}} {{ tr('başarısız') }}</p>
  <label class="flex items-center gap-2 my-3"><input type="checkbox" v-model="failed">{{ tr('Yalnız başarısız işlemler') }}</label>
  <p v-if="!(failed?failures:events).length">{{ tr('Gösterilecek olay yok.') }}</p>
  <ol>
    <li v-for="(e,i) in failed?failures:events" :key="i">
      <strong>{{labels[e.action]||tr('Diğer işlem')}}</strong>
      <span :class="{failure:!e.success}"><component :is="e.success?ShieldCheck:ShieldAlert" :size="16"/>{{e.success?tr('Başarılı'):tr('Başarısız')}}</span>
      <small>{{e.created_at}} {{who&&e.actor_id?' · '+who(e.actor_id):''}}</small>
    </li>
  </ol>
</details>
</template>
<style scoped>
.security-events{min-width:0;overflow-wrap:anywhere}
ol{max-height:var(--size-400px);overflow:auto}
li{display:flex;align-items:center;flex-wrap:wrap;gap:var(--size-4px) var(--size-10px);padding:var(--size-10px) 0;border-top:var(--size-1px) solid var(--edge);font-size:var(--size-14px)}
small{width:var(--size-100pct);color:var(--muted)}
span{display:flex;align-items:center;gap:var(--size-4px);font-weight:600;font-size:var(--size-12px);color:var(--accent)}
.failure{color:light-dark(var(--color-a21b1b),var(--color-ffaaaa))}
</style>
