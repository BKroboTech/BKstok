<script setup lang="ts">
import {computed,ref} from 'vue'
import {FileSpreadsheet,CheckCircle,TriangleAlert} from '@lucide/vue'
import {kinds,tracking,type Catalog} from './products'

const props=defineProps<{path:string,catalog:Catalog}>()
const emit=defineEmits<{done:[count:number],busy:[value:boolean]}>()
const labels:Record<string,string>={name:'Ürün adı',category:'Kategori yolu',kind:'Ürün türü',tracking:'Takip tipi',unit:'Birim',brand:'Marka',manufacturer:'Üretici',model:'Model',mpn:'MPN',barcode:'Barkod',summary:'Özet',description:'Açıklama'}
type Sheet={headers:string[],sample:string[],count:number}
type Row={record:number,item:Record<string,string>,errors:string[]}
const file=ref<File>(),sheet=ref<Sheet>(),mapping=ref<string[]>([])
const category=ref(''),kind=ref('consumable'),busy=ref(false),error=ref('')
const rows=ref<Row[]>([]),token=ref(''),approved=ref(false),onlyErrors=ref(false)
const invalid=computed(()=>rows.value.filter(r=>r.errors.length))
const duplicate=computed(()=>mapping.value.some((key,i)=>key&&mapping.value.indexOf(key)!==i))
function reset(){
  token.value='';approved.value=false;rows.value=[];onlyErrors.value=false;error.value=''
}
function pick(event:Event){
  const input=event.target as HTMLInputElement
  file.value=input.files?.[0]
  sheet.value=undefined
  reset()
  if(file.value)void send('inspect')
}
async function send(action:'inspect'|'preview'|'confirm'){
  if(!file.value||busy.value)return
  if(file.value.size>1048576){error.value='Dosya en fazla 1 MiB olabilir.';return}
  error.value=''
  busy.value=true;emit('busy',true)
  const body=new FormData()
  body.set('action',action);body.set('file',file.value)
  if(action!=='inspect'){
    body.set('kind',kind.value)
    if(category.value)body.set('category_id',category.value)
    mapping.value.forEach((key,i)=>{if(key)body.set('map['+key+']',String(i))})
  }
  if(action==='confirm'){
    body.set('token',token.value);body.set('approved',approved.value?'1':'0')
  }
  try{
    const res=await fetch(props.path,{method:'POST',cache:'no-store',body,headers:{Accept:'application/json','X-CSRF-TOKEN':document.querySelector<HTMLElement>('#app')!.dataset.token!}})
    if([401,419,423,428].includes(res.status)){location.reload();return}
    const data=await res.json().catch(()=>({}))
    if(!res.ok){
      if(res.status===409)reset()
      throw Error(res.status===409?'Önizleme değişti, daha önce kullanıldı veya süresi doldu. Listeyi yenileyip tekrar inceleyin.':res.status===403?'Ürün oluşturma yetkiniz yok.':res.status===429?'İstek sınırına ulaşıldı. Bir dakika bekleyin.':data.errors?.file?.[0]||'Dosyayı, alanları ve kategori seçimini kontrol edin.')
    }
    if(action==='inspect'){
      sheet.value=data
      mapping.value=data.headers.map((h:string)=>Object.keys(labels).find(k=>k===h.toLowerCase()||labels[k].toLocaleLowerCase('tr')===h.toLocaleLowerCase('tr'))||'')
    }else if(action==='preview'){
      rows.value=data.rows;token.value=data.token||'';approved.value=false;onlyErrors.value=false
    }else emit('done',data.created)
  }catch(e){error.value=(e as Error).message}
  finally{busy.value=false;emit('busy',false)}
}
</script>
<template>
<div class="table-import">
  <h1 class="flex items-center gap-2"><FileSpreadsheet/>Tablodan içe aktar</h1>
  <p>Yalnızca yeni ürün taslakları oluşturulur. Mevcut ürünler, stok ve fiyatlar değişmez. Tek sayfalı XLSX, UTF-8 CSV veya JSON seçin. En fazla 1 MiB, 200 ürün ve 40 sütun.</p>
  <fieldset :disabled="busy">
    <label>Ürün tablosu<input type="file" accept=".xlsx,.csv,.json" @change="pick"></label>
    <template v-if="sheet">
      <h2>{{sheet.count}} kayıt · Sütun eşleştirme</h2>
      <p>Ürün adını eşleştirin. İlk kayıt örnek olarak gösterilir. Barkodları baştaki sıfırları korumak için metin olarak kaydedin.</p>
      <div class="mapping" @change="reset">
        <label v-for="(header,i) in sheet.headers" :key="i">{{header}}
          <small>{{sheet.sample[i]||'—'}}</small>
          <select v-model="mapping[i]" :aria-label="header+' eşleştirmesi'">
            <option value="">Aktarma</option>
            <option v-for="(title,key) in labels" :key="key" :value="key">{{title}}</option>
          </select>
        </label>
        <label>Boş kategori için<select v-model="category"><option value="">Dosyadaki tam yolu kullan</option><option v-for="c in catalog.categories" :value="String(c.id)" :key="c.id">{{c.path}}</option></select></label>
        <label>Varsayılan ürün türü<select v-model="kind"><option v-for="(title,key) in kinds" :key="key" :value="key">{{title}}</option></select></label>
      </div>
      <p>Boş birim adet kabul edilir. Takip tipi boşsa adet için miktar, diğer birimler için ölçü seçilir. Birim ve takip tipi kayıttan sonra değiştirilemez.</p>
      <p v-if="duplicate" role="alert">Aynı hedef alan birden fazla sütunda seçildi.</p>
      <button class="primary" :disabled="duplicate||!mapping.includes('name')" @click="send('preview')">Aktarımı önizle</button>
      <template v-if="rows.length">
        <h2 aria-live="polite">{{rows.length}} kayıt · {{invalid.length}} hatalı</h2>
        <label v-if="invalid.length"><input type="checkbox" v-model="onlyErrors"> Yalnız hatalı kayıtlar</label>
        <p v-if="invalid.length">Hiçbir ürün kaydedilmedi. Hataları düzeltip dosyayı tekrar seçin.</p>
        <div class="review" tabindex="0" aria-label="Aktarım kayıtları">
          <article v-for="r in onlyErrors?invalid:rows" :key="r.record">
            <strong><TriangleAlert v-if="r.errors.length"/><CheckCircle v-else/>{{r.record}} · {{r.item.name||'Ad eksik'}}</strong>
            <p>{{r.item.category||'Kategori eksik'}} · {{kinds[r.item.kind]||r.item.kind}} · {{tracking[r.item.tracking]||r.item.tracking}} · {{r.item.unit}}</p>
            <template v-for="(value,key) in r.item" :key="key"><p v-if="value&&labels[key]&&!['name','kind','tracking','unit','category'].includes(key)">{{labels[key]}} · {{value}}</p></template>
            <p v-for="issue in r.errors" :key="issue" role="alert">{{issue}}</p>
          </article>
        </div>
        <template v-if="token">
          <label><input type="checkbox" v-model="approved"> {{rows.length}} ürünün taslak olarak oluşturulmasını onaylıyorum.</label>
          <button class="primary" :disabled="!approved" @click="send('confirm')">Taslakları oluştur</button>
        </template>
      </template>
    </template>
  </fieldset>
  <p v-if="busy" role="status">Tablo işleniyor…</p>
  <p v-if="error" role="alert">{{error}}</p>
</div>
</template>
<style scoped>
fieldset,.mapping{display:grid;gap:14px;grid-template-columns:minmax(0,1fr);min-width:0;margin:16px 0}
.mapping{grid-template-columns:repeat(auto-fit,minmax(min(210px,100%),1fr))}
.mapping label,.review{min-width:0;background:var(--bg);border-radius:16px;padding:12px}
.mapping small{display:block;overflow:hidden;white-space:nowrap;text-overflow:ellipsis}
.review{max-height:46vh;overflow:auto}
.review article{padding:12px;border-bottom:1px solid var(--edge)}
.review strong{display:flex;align-items:center;gap:10px}
.review svg{flex:none;width:20px}
.table-import input[type=file]{display:block;max-width:100%;height:auto;padding:10px 0}
input::file-selector-button{background:var(--soft);padding:10px;border-radius:12px;margin-right:8px;cursor:pointer}
</style>
