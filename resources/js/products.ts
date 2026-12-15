
import {tr,language} from './locale'
import type {Field,Row} from './structure'
export const kinds:Record<string,string>={asset:tr('Demirbaş'),consumable:tr('Sarf')}
export const statuses:Record<string,string>={draft:tr('Taslak'),pending:tr('Onay bekliyor'),active:tr('Aktif'),archived:tr('Arşiv')}
export const tracking:Record<string,string>={quantity:tr('Adet'),measure:tr('Ölçü'),individual:tr('Bireysel')}
export const physical:Record<string,string>={sealed:tr('Ambalajlı'),new:tr('Yeni'),used:tr('İkinci el'),worn:tr('Yıpranmış'),damaged:tr('Hasarlı'),scrap:tr('Hurda')}
export const working:Record<string,string>={working:tr('Çalışıyor'),partial:tr('Kısmi'),faulty:tr('Arızalı'),untested:tr('Test edilmedi'),repair:tr('Onarımda'),na:tr('Uygulanamaz')}
export const actions:Record<string,string>={create:tr('Oluşturuldu'),save:tr('Düzenlendi'),archive:tr('Arşivlendi'),restore:tr('Taslağa alındı'),purchase:tr('Satın alma kaydedildi'),device:tr('Cihaz kaydedildi'),condition:tr('Cihaz durumu güncellendi')}
export type Attribute=Field & {value:string|string[]|null,custom?:boolean}
export type Product={
  cover?:{id:string,ai:boolean}|null,
  id:number,version:number,code:string,uuid:string,name:string,category_id:number|null,
  kind:string,tracking:string,status:string,unit:string,tags:string[],attributes:Attribute[],
  physical?:string,working?:string,brand?:string,manufacturer?:string,model?:string,mpn?:string,
  barcode?:string,summary?:string,description?:string,notes?:string,location_ids:number[],created_at:string,
  devices:{id:number,code:string,uuid:string,serial:string,location_id:number,physical:string,working:string}[],
  purchases:{id:number,purchased_on:string,supplier:string,invoice?:string,warranty_until?:string,quantity:string,unit_price:string,currency:string,total:string,url?:string}[],
  history:{id:number,action:string,username:string,created_at:string,changed:string}[]
}
export type Catalog={ai:boolean,export:boolean,items:Product[],categories:Row[],locations:Row[],admin:boolean,create:boolean,edit:boolean}
// Keep MariaDB DECIMAL strings intact, including totals beyond JS integer precision.
export function formatTR(value:string|number){
  const text=typeof value==='number'?value.toFixed(8):value
  if(!/^-?\d+(\.\d+)?$/.test(text))return text
  const [whole,fraction='']=text.split('.')
  const grouped=whole.replace(/\B(?=(\d{3})+(?!\d))/g,language==='en'?',':'.')
  const digits=fraction.replace(/0+$/,'')
  return digits?grouped+(language==='en'?'.':',')+digits:grouped
}
export function display(v:Attribute['value'],type:string){
  if(type==='range'&&Array.isArray(v))return v.map(formatTR).join(' – ')
  if(typeof v==='string'&&['integer','decimal','quantity'].includes(type))return formatTR(v)
  return Array.isArray(v)?v.join(' · '):v==='yes'?tr('Evet'):v==='no'?tr('Hayır'):v??'—'
}
export function decimal(text:string){
  return text.trim().replace(',','.')
}
const units:Record<string,[string,number]>={mm:['m',-3],cm:['m',-2],m:['m',0],km:['m',3],mg:['g',-3],g:['g',0],kg:['g',3],mL:['L',-3],L:['L',0],mV:['V',-3],V:['V',0],kV:['V',3],mA:['A',-3],A:['A',0],Ω:['Ω',0],kΩ:['Ω',3],MΩ:['Ω',6]}
function factor(unit:string):[string,number]{return Object.hasOwn(units,unit)?units[unit]:[unit,0]}
function scaled(value:string,unit:string){
  if(!/^-?\d{1,24}(\.\d{1,12})?$/.test(value))return null
  const [whole,frac='']=value.split('.')
  return BigInt(whole+frac)*10n**BigInt(15+factor(unit)[1]-frac.length)
}
export function matches(f:Attribute,key:string,unit:string,min:string,max:string){
  if(f.key!==key||typeof f.value!=='string'||factor(f.unit||'')[0]!==factor(unit)[0])return false
  const n=scaled(f.value,f.unit||'')
  const lower=scaled(decimal(min),unit),upper=scaled(decimal(max),unit)
  return n!==null&&(!min||(lower!==null&&lower<=n))&&(!max||(upper!==null&&upper>=n))
}
