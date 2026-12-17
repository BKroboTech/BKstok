<script setup lang="ts">
import {ref} from 'vue'
import {Camera,FileSpreadsheet,FolderOpen,Images,PackageOpen,ShieldCheck} from '@lucide/vue'
import {language} from './locale'

const options={
  image:[Images,'Fotoğraf seç','Choose photos','Fotos auswählen'],
  barcode:[Camera,'Fotoğraf çek veya seç','Take or choose photo','Foto aufnehmen oder wählen'],
  camera:[Camera,'Fotoğraf çek','Take photo','Foto aufnehmen'],
  table:[FileSpreadsheet,'Tablo seç','Choose table','Tabelle auswählen'],
  archive:[ShieldCheck,'Arşiv seç','Choose archive','Archiv auswählen'],
  pack:[PackageOpen,'Paket seç','Choose package','Paket auswählen'],
  file:[FolderOpen,'Dosya seç','Choose file','Datei auswählen']
} as const
defineProps<{kind:keyof typeof options}>()
const selected=ref('')
const lang={tr:1,en:2,de:3} as const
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
    {{options[kind][lang[language]]}}
  </span>
  <slot/>
  <small v-if="selected" aria-hidden="true">{{selected}}</small>
</span>
</template>
<style scoped>
label .upload-control{position:relative;display:grid;grid-template-columns:minmax(0,1fr);width:100%;min-width:0;max-width:100%;border:0;padding:0;gap:5px;margin:6px 0;cursor:pointer}
label .upload-action{display:flex;align-items:center;justify-content:center;gap:9px;min-height:48px;padding:10px 14px;margin:0;border:1px solid #207fba;background:#096ca8;color:white;border-radius:12px;line-height:1.4;text-align:center;overflow-wrap:anywhere}
.upload-action svg{flex:none}
.upload-control:hover .upload-action{background:#085d92}
.upload-control:has(:disabled){opacity:.55;cursor:not-allowed}
.upload-control :slotted(input[type=file]){position:absolute!important;inset:0!important;width:100%!important;height:100%!important;min-height:0!important;margin:0!important;padding:0!important;opacity:0;cursor:inherit}
.upload-control small{display:block;min-width:0;overflow-wrap:anywhere;line-height:1.5;color:var(--muted)}
</style>
