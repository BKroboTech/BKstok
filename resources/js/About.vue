<script setup lang="ts">
import {ref} from 'vue'
import {X, Mail, ExternalLink, GitBranch, BookOpen, Scale} from '@lucide/vue'
import {version} from '../../package.json'
import {tr} from './locale'

const dialog=ref<HTMLDialogElement>()
const developer='BKroboTech'
const email='info@bahadirkondur.com'
const profile='https://github.com/'+developer
const repo=profile+'/BKstok'
const links=[
  {icon:GitBranch,label:tr('GitHub deposu'),href:repo},
  {icon:BookOpen,label:tr('Sürüm notları'),href:repo+'/releases/tag/v'+version},
  {icon:Scale,label:tr('MIT lisansı'),href:repo+'/blob/v'+version+'/LICENSE'}
]
defineExpose({open:()=>dialog.value?.showModal()})
</script>

<template>
  <dialog ref="dialog" aria-labelledby="about-title" class="about" @keydown.esc.stop>
    <button class="dismiss" autofocus :aria-label="tr('Kapat')" @click="dialog?.close()"><X :size="20"/></button>
    <img src="/icons/icon-192.png?v=28" alt="" width="76" height="76">
    <h2 id="about-title">{{tr('BKstok hakkında')}}</h2>
    <p>{{tr('Envanter ve stok yönetimi')}}</p>
    <strong>{{tr('Sürüm')}} v{{version}}</strong>
    <div class="contact">
      <small>{{tr('Geliştirici')}}</small>
      <b>Bahadır KONDUR</b>
      <a :href="profile" target="_blank" rel="noopener noreferrer">@{{developer}} <ExternalLink :size="14"/></a>
      <a :href="'mailto:'+email"><Mail :size="16"/>{{email}}</a>
    </div>
    <a v-for="link in links" :key="link.href" :href="link.href" target="_blank" rel="noopener noreferrer" class="resource">
      <component :is="link.icon" :size="18"/>{{link.label}}<ExternalLink :size="14"/>
    </a>
  </dialog>
</template>

<style scoped>
.about{margin:auto;width:min(390px,94vw);max-height:90dvh;overflow:auto;background:var(--card);color:var(--fg);padding:24px;border-radius:22px;border-top:4px solid #ff881c;box-shadow:0 22px 70px #06132655;text-align:center}
.about::backdrop{background:#061326aa}
.dismiss{position:absolute;right:8px;top:8px}
.about img{margin:0 auto 10px}
h2{font-size:22px;font-weight:600}
p{margin:2px 0 12px}
strong{display:inline-block;border-radius:24px;background:#0d70b0;color:white;font-size:13px;padding:5px 14px}
.contact{margin:18px 0 12px;padding:14px 8px 4px;border-radius:14px;background:var(--bg)}
small,b{display:block}
small{color:var(--muted);font-size:12px}
a{display:flex;align-items:center;justify-content:center;gap:8px;min-height:44px;font-size:14px;color:light-dark(#075f9c,#88ceff);overflow-wrap:anywhere}
a:hover{text-decoration:underline}
.resource{justify-content:flex-start;border-bottom:1px solid var(--line);font-weight:600}
.resource:last-child{border:0}
.resource svg:last-child{margin-left:auto}
</style>
