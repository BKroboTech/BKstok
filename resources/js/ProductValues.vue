<script setup lang="ts">
import {tr} from './locale'

import type {Field} from './structure'
defineProps<{fields:Field[]}>()
const values=defineModel<Record<string,string|string[]|null>>({required:true})
function range(key:string,index:number,value:string){
  const part=values.value[key]
  const next=Array.isArray(part)?[...part]:['','']
  next[index]=value.replace(',','.')
  values.value[key]=next.some(Boolean)?next:null
}
</script>
<template>
<div v-for="f in fields" :key="f.key">
  <label v-if="f.type==='file'">{{f.label}} {{ tr('· Dosya yükleme medya modülüyle açılacak') }}</label>
  <fieldset v-else-if="f.type==='range'"><legend>{{f.label}}</legend>
    <div class="grid grid-cols-2 gap-2"><input v-for="i in [0,1]" :key="i" :aria-label="f.label+(i?(' '+tr('bitiş')):(' '+tr('başlangıç')))" :placeholder="i?tr('Bitiş'):tr('Başlangıç')" :value="values[f.key]?.[i]" @input="range(f.key,i,($event.target as HTMLInputElement).value)"></div>
  </fieldset>
  <fieldset v-else-if="f.type==='multiselect'"><legend>{{f.label}}</legend>
    <label v-for="option in f.options" :key="option" class="flex items-center gap-2">
      <input type="checkbox" :checked="values[f.key]?.includes(option)" @change="values[f.key]=($event.target as HTMLInputElement).checked?[...(values[f.key] as string[]||[]),option]:(values[f.key] as string[]).filter(x=>x!==option)">{{option}}
    </label>
  </fieldset>
  <label v-else>{{f.label}}{{f.unit?' · '+f.unit:''}}
    <select v-if="f.type==='select'||f.type==='boolean'" v-model="values[f.key]">
      <option :value="null">{{ tr('Belirtilmedi') }}</option>
      <template v-if="f.type==='boolean'"><option value="yes">{{ tr('Evet') }}</option><option value="no">{{ tr('Hayır') }}</option></template>
      <option v-else v-for="option in f.options" :key="option">{{option}}</option>
    </select>
    <input v-else v-model="values[f.key]" :type="['date','url'].includes(f.type)?f.type:'text'" :inputmode="['quantity','integer','decimal'].includes(f.type)?'decimal':'text'">
  </label>
</div>
</template>
