<script setup lang="ts">
import {ref} from 'vue'
import {X, ExternalLink, GitBranch, BookOpen, Scale} from '@lucide/vue'
import {version} from './version'
import {tr} from './locale'

const dialog=ref<HTMLDialogElement>()
const developer='BKroboTech'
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
    </div>
    <a v-for="link in links" :key="link.href" :href="link.href" target="_blank" rel="noopener noreferrer" class="resource">
      <component :is="link.icon" :size="18"/>{{link.label}}<ExternalLink :size="14"/>
    </a>
  </dialog>
</template>

<style scoped>
.about{margin:auto;width:min(var(--size-390px),var(--size-94vw));max-height:var(--size-90dvh);overflow:auto;background:var(--card);color:var(--fg);padding:var(--size-24px);border-radius:var(--size-22px);border-top:var(--size-4px) solid var(--accent);box-shadow:0 var(--size-22px) var(--size-70px) var(--color-06132655);text-align:center}
.about::backdrop{background:var(--color-061326aa)}
.dismiss{position:absolute;right:var(--size-8px);top:var(--size-8px)}
.about img{margin:0 auto var(--size-10px)}
h2{font-size:var(--size-22px);font-weight:600}
p{margin:var(--size-2px) 0 var(--size-12px)}
strong{display:inline-block;border-radius:var(--size-24px);background:var(--primary);color:var(--color-white);font-size:var(--size-13px);padding:var(--size-5px) var(--size-14px)}
.contact{margin:var(--size-18px) 0 var(--size-12px);padding:var(--size-14px) var(--size-8px) var(--size-4px);border-radius:var(--size-14px);background:var(--bg)}
small,b{display:block}
small{color:var(--muted);font-size:var(--size-12px)}
a{display:flex;align-items:center;justify-content:center;gap:var(--size-8px);min-height:var(--size-44px);font-size:var(--size-14px);color:light-dark(var(--color-075f9c),var(--color-88ceff));overflow-wrap:anywhere}
a:hover{text-decoration:underline}
.resource{justify-content:flex-start;border-bottom:var(--size-1px) solid var(--line);font-weight:600}
.resource:last-child{border:0}
.resource svg:last-child{margin-left:auto}
</style>
