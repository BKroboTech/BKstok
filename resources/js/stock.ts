export const labels:Record<string,string>={
  reserve:'Proje rezervasyonu',release:'Rezervasyon iptali',use_reserved:'Proje sarfı',lend:'Ödünç verme',return:'İade',maintenance:'Bakım ve onarım',calibration:'Kalibrasyon',project:'Yeni proje',
  initial:'İlk giriş',in:'Giriş',purchase:'Satın alma girişi',out:'Çıkış',transfer:'Transfer',consume:'Sarf',
  fault:'Arıza',repair:'Onarım',sale:'Satış',donation:'Bağış',loss:'Kayıp',scrap:'Hurda',
  count:'Sayım',adjust:'Sayım farkı',reverse:'Ters kayıt',approve:'Onayla',reject:'Reddet'
}
export const levels:Record<string,string>={empty:'Tükendi',critical:'Kritik',low:'Düşük',normal:'Normal',excess:'Fazla'}
export const states:Record<string,string>={matched:'Eşleşti',approved:'Onaylandı',rejected:'Reddedildi',pending:'Onay bekliyor'}
export const ruleLabels={critical:'Kritik',minimum:'Minimum',target:'Hedef',maximum:'Maksimum',pack_size:'Bir paketteki miktar'}
export type Rules=Partial<Record<keyof typeof ruleLabels,string>>
type Balance={id:number,location_id:number,device_id:number|null,available:string,faulty:string,reserved:string,loaned:string}
type Totals=Balance & {physical:string,owned:string,need:string,level:string}
export type Item={
  cover?:{id:string,ai:boolean}|null,
  id:number,name:string,unit:string,code:string,kind:string,tracking:string,cutoff:number,
  totals:Totals,balances:Balance[],rules:Rules|null,
  purchases:{id:number,supplier:string,quantity:string,purchased_on:string}[],
  devices:{id:number,number:number,location_id:number,serial:string}[]
}
type Event={id:number,number:number,product_id:number,device_id:number|null,created_at:string,actor_id?:number,reason?:string}
export type Assignment={id:number,product_id:number,number:number,kind:'reserve'|'lend',project_id?:number,borrower?:string,due_on?:string,photo_id?:string,quantity:string,remaining:string,reason:string,device_id:number|null,location_id:number,voided:boolean,created_at:string}
export type StockData={
  today:string,projects:{id:number,number:number,name:string}[],assignments:Assignment[],events:Record<number,number>,
  services:{id:number,product_id:number,device_id:number|null,performed_on:string,due_on?:string,kind:string,reason:string,document?:string}[],
  photos:{id:string,name:string,subject:string,subject_id:number}[],
  products:Item[],admin:boolean,actions:string[],locations:{id:number,path:string}[],
  counts:(Event & {expected:string,observed:string,difference:string,status:string,location_id:number})[],
  history:(Event & {action:string,unit:string,quantity:string,source_id:number|null,destination_id:number|null,
    source_before:string,source_after:string,destination_before:string,destination_after:string,reverse_of:number|null,document?:string})[]
}
export type Line={project_id?:number,assignment_id?:number,borrower?:string,photo_id?:string,performed_on?:string,due_on?:string,action:string,product_id:number,reason:string,location_id?:number,destination_id?:number,quantity?:string,unit?:string,device_id?:number|null,bucket?:string,document?:string,cutoff?:number,purchase_id?:number,count_id?:number,movement_id?:number}
export function choices(item:Item){
  const group=[['m','cm','mm','km'],['kg','g','mg'],['L','mL']].find(g=>g.includes(item.unit))
  const units=group&&item.tracking==='measure'?[...group]:[item.unit]
  if(item.rules?.pack_size&&item.tracking!=='individual')units.push('@pack')
  return units
}
export function code(prefix:string,n:number){
  return prefix+String(n).padStart(prefix==='H'?8:5,'0')
}
