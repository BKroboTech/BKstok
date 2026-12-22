<script setup lang="ts">
import {ref} from 'vue'
import {Camera,FileSpreadsheet,FolderOpen,Images,PackageOpen,ShieldCheck} from '@lucide/vue'
import {tr as t} from './locale'

const options={
  image:[Images,t('Fotoğraf seç')],
  barcode:[Camera,t('Fotoğraf çek veya seç')],
  camera:[Camera,t('Fotoğraf çek')],
  table:[FileSpreadsheet,t('Tablo seç')],
  archive:[ShieldCheck,t('Arşiv seç')],
  pack:[PackageOpen,t('Paket seç')],
  file:[FolderOpen,t('Dosya seç')]
} as const
defineProps<{kind:keyof typeof options}>()
const selected=ref('')
function update(event:Event){
  const input=event.target as HTMLInputElement
  selected.value=Array.from(input.files||[]).map(f=>f.name).join(', ')
  input.form?.addEventListener('reset',clear,{once:true})
}
function clear(){selected.value=''}
</script>
<template>
<span class="upload-control" @change.capture="update">
  <span class="upload-action" aria-hidden="true">
    <component :is="options[kind][0]" :size="20"/>
    {{options[kind][1]}}
  </span>
  <slot/>
  <small v-if="selected" aria-hidden="true">{{selected}}</small>
</span>
</template>
<style scoped>
label .upload-control{position:relative;display:grid;grid-template-columns:minmax(0,1fr);width:var(--size-100pct);min-width:0;max-width:var(--size-100pct);border:0;padding:0;gap:var(--size-5px);margin:var(--size-6px) 0;cursor:pointer}
label .upload-action{display:flex;align-items:center;justify-content:center;gap:var(--size-9px);min-height:var(--size-48px);padding:var(--size-10px) var(--size-14px);margin:0;border:var(--size-1px) solid var(--color-207fba);background:var(--color-096ca8);color:var(--color-white);border-radius:var(--size-12px);line-height:1.4;text-align:center;overflow-wrap:anywhere}
.upload-action svg{flex:none}
.upload-control:hover .upload-action{background:var(--color-085d92)}
.upload-control:has(:disabled){opacity:.55;cursor:not-allowed}
.upload-control :slotted(input[type=file]){position:absolute!important;inset:0!important;width:var(--size-100pct)!important;height:var(--size-100pct)!important;min-height:0!important;margin:0!important;padding:0!important;opacity:0;cursor:inherit}
.upload-control small{display:block;min-width:0;overflow-wrap:anywhere;line-height:1.5;color:var(--muted)}
</style>
