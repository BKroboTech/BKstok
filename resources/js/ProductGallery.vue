<script setup lang="ts">
import {tr} from './locale'

import {onMounted,ref} from 'vue'
import {api} from './api'
type Photo={id:string,series:string,revision:number,featured:boolean,kind:string,mime:string,description?:string}
const props=defineProps<{path:string}>()
const photos=ref<Photo[]>([]),index=ref(0)
onMounted(async()=>{
  try{
    const {files}:{files:Photo[]}=await api(props.path)
    photos.value=files.filter(f=>f.mime.startsWith('image/')&&(f.featured||!files.some(g=>g.series===f.series&&g.revision>f.revision)))
      .sort((a,b)=>Number(b.featured)-Number(a.featured))
  }catch{photos.value=[]}
})
</script>
<template>
<figure v-if="photos.length" class="gallery">
  <img :src="path+'/'+photos[index].id+'/1024'" :alt="photos[index].description||tr('Ürün görseli')">
  <figcaption v-if="photos[index].kind==='ai'">{{ tr('AI temsili') }}</figcaption>
  <div v-if="photos.length>1" class="chips">
    <button v-for="(photo,i) in photos" :key="photo.id" :aria-label="(tr('Görsel')+' ')+(i+1)" :aria-pressed="index===i" @click="index=i">
      <img :src="path+'/'+photo.id+'/256'" loading="lazy" alt="">
    </button>
  </div>
</figure>
</template>
<style scoped>
.gallery{min-width:0}
.gallery>img{background:var(--bg);border-radius:var(--size-18px);width:var(--size-100pct);height:clamp(var(--size-180px),var(--size-32vh),var(--size-380px));object-fit:contain}
.gallery button{flex:none;width:var(--size-72px);height:var(--size-58px);padding:var(--size-3px);background:var(--bg)}
.gallery button[aria-pressed=true]{border:var(--size-3px) solid var(--accent)}
.gallery button img{width:var(--size-100pct);height:var(--size-100pct);object-fit:contain}
</style>
