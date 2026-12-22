<script setup lang="ts">
import {computed,ref} from 'vue'
import {tr} from './locale'
import {api} from './api'
import type {Row} from './structure'

const props=defineProps<{rows:Row[],endpoint:string}>()
const emit=defineEmits(['saved','cancel'])
const kinds={D:'Dolap',R:'Raf',KS:'Keson',C:'Çekmece',B:'Bölme',UK:'Üst Kapak',OK:'Orta Kapak',AK:'Alt Kapak'}
type Kind=keyof typeof kinds
type Level={kind:Kind,start:number,count:number}
type Group={levels:Level[],style:'plain'|'shelf'|'doors',name:string}
type Item={name:string,kind:string,physical_code:string,parent:number|null,position:number}
const groups=ref<Group[]>([])
const parent=ref<number|null>(null),busy=ref(false),error=ref('')
const active=computed(()=>props.rows.filter(r=>!r.archived))
const base=computed(()=>active.value.find(r=>r.id===parent.value)?.physical_code||'')
function level(kind:Kind,start=1,count=1):Level{return {kind,start,count}}
function add(style:Group['style']|'drawers'){
  const kind=style==='drawers'?'KS':'D'
  const taken=new Set([...props.rows.map(r=>r.physical_code),...plan.value.items.map(r=>r.physical_code)])
  let start=1
  while(taken.has((base.value?base.value+'-':'')+kind+start))start++
  const levels=[level(kind,start)]
  if(style==='drawers')levels.push(level('C',1,5))
  groups.value.push({levels,style:style==='drawers'?'plain':style,name:style==='shelf'?tr('Sol Dolap'):style==='doors'?tr('Sağ Dolap'):style==='drawers'?tr('Keson'):''})
}
const plan=computed(()=>{
  const items:Item[]=[]
  const seen=new Set(props.rows.map(r=>r.physical_code?.toUpperCase()))
  let issue=''
  function put(kind:Kind,part:string,name:string,index:number|null,position:number){
    const prefix=index===null?base.value:items[index].physical_code
    const code=prefix?prefix+'-'+part:part
    if(!/^[A-Z][A-Z0-9-]{0,63}$/.test(code))issue=tr('Kod biçimini kontrol edin.')+' '+code
    if(seen.has(code))issue=tr('Kod kullanımda')+' · '+code
    seen.add(code)
    return items.push({name,kind:tr(kinds[kind]),physical_code:code,parent:index,position})-1
  }
  function build(g:Group,depth:number,index:number|null){
    const l=g.levels[depth]
    if(!l)return
    if(!Number.isInteger(l.start)||!Number.isInteger(l.count)||l.start<1||l.count<1||l.start+l.count>1000000){
      issue=tr('Başlangıç ve adet pozitif tam sayı olmalı.')
      return
    }
    for(let n=l.start;n<l.start+l.count;n++){
      if(items.length>=500){issue=tr('Bir seferde en fazla 500 konum oluşturabilirsiniz.');return}
      const name=depth===0&&g.name.trim()?g.name.trim()+(l.count>1?' '+n:''):tr(kinds[l.kind])+' '+n
      const id=put(l.kind,l.kind+n,name,index,n)
      if(g.style==='shelf'){
        for(let r=1;r<=4;r++)put('R','R'+r,tr('Raf')+' '+r,id,r)
        put('AK','AK',tr('Alt Kapak'),id,5)
      }else if(g.style==='doors'){
        const doors:Kind[]=['UK','OK','AK']
        doors.forEach((k,i)=>{
          put(k,k+'1',tr(kinds[k])+' ('+tr('Sol')+')',id,i*2+1)
          put(k,k+'2',tr(kinds[k])+' ('+tr('Sağ')+')',id,i*2+2)
        })
      }else build(g,depth+1,id)
    }
  }
  for(const g of groups.value)build(g,0,null)
  if(items.length>500)issue=tr('Bir seferde en fazla 500 konum oluşturabilirsiniz.')
  return {items,issue}
})
let last='',key=''
async function save(){
  if(busy.value||plan.value.issue||!plan.value.items.length)return
  const data={action:'bulk',parent_id:parent.value,items:plan.value.items}
  const signature=JSON.stringify([props.endpoint,data])
  if(last!==signature){key=crypto.randomUUID();last=signature}
  busy.value=true
  try{
    await api(props.endpoint,'POST',{...data,request_id:key})
    emit('saved',data.items.length)
  }catch(e){error.value=(e as Error).message}
  finally{busy.value=false}
}
</script>
<template>
<form class="bulk" @submit.prevent="save" @input="error=''">
  <fieldset :disabled="busy">
    <h2>{{tr('Toplu oluştur')}}</h2>
    <label>{{tr('Üst konum')}}<select v-model="parent">
      <option :value="null">{{tr('Ana seviye')}}</option>
      <option v-for="r in active" :key="r.id" :value="r.id">{{r.path}} {{r.physical_code}}</option>
    </select></label>
    <p>{{tr('Şablonları birleştirin veya kendi dizinizi kurun. Kaydedene kadar konum eklenmez.')}}</p>
    <div class="choices">
      <button type="button" @click="add('shelf')">+ {{tr('4 raf ve alt kapak')}}</button>
      <button type="button" @click="add('doors')">+ {{tr('6 kapak')}}</button>
      <button type="button" @click="add('drawers')">+ {{tr('5 çekmeceli keson')}}</button>
      <button type="button" @click="add('plain')">+ {{tr('Özel dizi')}}</button>
    </div>
    <div v-for="(g,i) in groups" :key="i" class="group">
      <div class="choices"><strong>{{i+1}} · {{g.style==='plain'?tr('Özel dizi'):tr(g.style==='shelf'?'4 raf ve alt kapak':'6 kapak')}}</strong>
        <button type="button" @click="groups.splice(i,1)">{{tr('Grubu kaldır')}}</button>
      </div>
      <label>{{tr('Konum adı')}}<input @keydown.enter.prevent v-model="g.name" maxlength="105" :placeholder="tr(kinds[g.levels[0].kind])"></label>
      <div v-for="(l,j) in g.levels" :key="j" class="level">
        <label>{{j?tr('Alt kayıt'):tr('Konum türü')}}<select v-model="l.kind" :disabled="g.style!=='plain'">
          <option v-for="(label,k) in kinds" :key="k" :value="k">{{k}} · {{tr(label)}}</option>
        </select></label>
        <label>{{tr('Başlangıç')}}<input @keydown.enter.prevent type="number" min="1" max="999999" required v-model.number="l.start"></label>
        <label>{{tr('Adet')}}<input @keydown.enter.prevent type="number" min="1" max="500" required v-model.number="l.count"></label>
      </div>
      <div class="choices" v-if="g.style==='plain'">
        <button type="button" v-if="g.levels.length<8" @click="g.levels.push(level(g.levels.at(-1)?.kind==='D'?'R':g.levels.at(-1)?.kind==='KS'?'C':'B'))">+ {{tr('Alt seviye')}}</button>
        <button type="button" v-if="g.levels.length>1" @click="g.levels.pop()">{{tr('Son seviyeyi kaldır')}}</button>
      </div>
    </div>
    <h3 aria-live="polite">{{tr('Konum önizlemesi')}} · {{plan.items.length}}</h3>
    <ol v-if="plan.items.length" class="preview">
      <li v-for="(item,i) in plan.items" :key="i" :class="{root:item.parent===null}"><b>{{item.physical_code}}</b> {{item.name}}</li>
    </ol>
    <p v-if="plan.issue||error" role="alert">{{plan.issue||error}}</p>
    <div class="choices"><button type="button" @click="emit('cancel')">{{tr('İptal')}}</button>
      <button class="primary" type="submit" :disabled="!!plan.issue||!plan.items.length">{{tr('Konumları kaydet')}}</button>
    </div>
  </fieldset>
</form>
</template>
<style scoped>
.bulk fieldset,.group{display:grid;gap:var(--size-12px);min-width:0;grid-template-columns:minmax(0,1fr)}
.bulk{margin-block:var(--size-12px)}
.group,.preview{padding:var(--size-12px);border:var(--size-1px) solid var(--line);border-radius:var(--size-14px)}
.choices{display:flex;gap:var(--size-8px);flex-wrap:wrap;align-items:center;justify-content:space-between}
.choices button:not(.primary){border:var(--size-1px) solid var(--line);border-radius:var(--size-12px);padding:var(--size-8px) var(--size-12px)}
.level{display:grid;gap:var(--size-8px);grid-template-columns:2fr 1fr 1fr}
.level>*{min-width:0}
.bulk :is(input,select){width:var(--size-100pct);min-width:0}
.preview{max-height:var(--size-34dvh);overflow:auto;overflow-wrap:anywhere}
.preview li{padding:var(--size-4px) var(--size-12px)}
.preview .root{padding-left:0;font-weight:700;background:var(--bg)}
.preview b{display:inline-block;min-width:var(--size-8em);color:var(--fg)}
.bulk [role=alert]{overflow-wrap:anywhere;border-left:var(--size-4px) solid var(--color-f7821b);padding-left:var(--size-10px)}
@media(max-width:var(--breakpoint-520)){.level{grid-template-columns:repeat(2,minmax(0,1fr))}.level label:first-child{grid-column:1/-1}}
</style>
