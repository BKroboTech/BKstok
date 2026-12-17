<script setup lang="ts">
import FilePicker from "./FilePicker.vue"
import {tr} from './locale'

import {ref} from 'vue'
import {Trash2,Plus} from '@lucide/vue'
import {type Field,types,split} from './structure'

const fields=defineModel<Field[]>({required:true})
const error=ref('')
async function read(event:Event){
  const input=event.target as HTMLInputElement
  const file=input.files?.[0]
  input.value=''
  if(!file)return
  error.value=''
  try{
    if(file.size>256000)throw Error()
    const data=JSON.parse(await file.text())
    if(data?.version!==1||!Array.isArray(data.fields)||data.fields.length+fields.value.length>100)throw Error()
    const valid=data.fields.every((f:Field)=>f&&typeof f.key==='string'&&typeof f.label==='string'
      &&Object.hasOwn(types,f.type)&&(!f.unit||typeof f.unit==='string')&&
      (!f.options||(Array.isArray(f.options)&&f.options.every(x=>typeof x==='string'))))
    if(!valid)throw Error()
    fields.value=[...fields.value,...data.fields]
  }catch{error.value=tr('Geçerli bir v1 şablonu seçin. En fazla 100 alan ve 256 KB kabul edilir.')}
}
function change(f:Field){
  delete f.options
  delete f.unit
}
</script>
<template>
<fieldset class="grid gap-3 min-w-0">
  <legend class="font-semibold mb-3">{{ tr('Teknik alanlar') }}</legend>
  <div v-for="(f,i) in fields" :key="i" class="field-panel grid sm:grid-cols-2 gap-2">
    <label>{{ tr('Alan adı') }}<input v-model="f.label" required maxlength="100" :placeholder="tr('Uzunluk')"></label>
    <label>{{ tr('Alan anahtarı') }}<input v-model="f.key" required pattern="[a-z][a-z0-9_]{0,49}" placeholder="length"></label>
    <label>{{ tr('Veri tipi') }}<select v-model="f.type" @change="change(f)">
      <option v-for="(label,k) in types" :key="k" :value="k">{{label}}</option>
    </select></label>
    <label v-if="f.type==='quantity'">{{ tr('Birim') }}<input v-model="f.unit" required maxlength="24" placeholder="mm"></label>
    <label v-if="['select','multiselect'].includes(f.type)">{{ tr('Seçenekler (virgülle)') }}
      <input :value="f.options?.join(', ')" required @change="f.options=split(($event.target as HTMLInputElement).value)">
    </label>
    <button type="button" @click="fields.splice(i,1)" class="self-end"><Trash2 :size="16"/>{{ tr('Alanı kaldır') }}</button>
  </div>
  <div class="flex gap-2 flex-wrap">
    <button type="button" :disabled="fields.length>=100" @click="fields.push({key:'',label:'',type:'text'})"><Plus :size="16"/>{{ tr('Alan ekle') }}</button>
    <label>{{ tr('Şablon al') }}<FilePicker kind="file"><input :aria-label="tr('Şablon al')" type="file" accept=".json" @change="read"></FilePicker></label>
  </div>
  <p v-if="error" role="alert">{{error}}</p>
</fieldset>
</template>
