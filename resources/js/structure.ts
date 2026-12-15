export type Field = {key:string,label:string,type:string,unit?:string,options?:string[]}
export type Row = {
  id:number,name:string,parent_id:number|null,position:number,depth:number,path:string,
  archived:boolean,kind?:string,code?:string,physical_code?:string,icon?:string,
  color?:string,fields?:Field[],effective?:Field[],tags?:string[],merged_into?:number
}
export const types:Record<string,string>={
  text:'Metin',integer:'Tam sayı',decimal:'Ondalık sayı',quantity:'Birimli sayı',
  boolean:'Evet / hayır',select:'Tek seçim',multiselect:'Çoklu seçim',
  date:'Tarih',range:'Aralık',url:'Bağlantı',file:'Dosya'
}
export function split(text:string){
  return text.split(',').map(x=>x.trim()).filter(Boolean)
}
export function saveTemplate(row:Row){
  const data=JSON.stringify({version:1,fields:row.fields})
  const url=URL.createObjectURL(new Blob([data],{type:'application/json'}))
  const link=document.createElement('a')
  link.href=url
  link.download='bkstok-template-'+row.id+'.json'
  link.click()
  setTimeout(()=>URL.revokeObjectURL(url),1000)
}
