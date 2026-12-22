import trMessages from '../../lang/tr.json' with {type:'json'}
import enMessages from '../../lang/en.json' with {type:'json'}
import deMessages from '../../lang/de.json' with {type:'json'}

const catalog: Record<string, Record<string, string>> = {tr:trMessages,en:enMessages,de:deMessages}

export const languages = {tr:'Türkçe', en:'English', de:'Deutsch'} as const
type Language = keyof typeof languages
function readLanguage():Language {
  if (typeof window === 'undefined') return 'tr'
  const code = localStorage.getItem('bk-language')
  return code === 'en' || code === 'de' ? code : 'tr'
}
export const language = readLanguage()
export function tr(key:string):string {
  return Object.hasOwn(catalog[language],key) ? catalog[language][key] : key
}
if(typeof document !== 'undefined'){
  document.documentElement.lang=language
  document.title='BKstok · '+tr('Envanter')
}
export function changeLanguage(event:Event){
  const select=event.target as HTMLSelectElement
  const code=select.value
  if(!Object.hasOwn(languages,code)||code===language)return
  if(Array.from(document.querySelectorAll<HTMLInputElement | HTMLTextAreaElement>('main input:not([type=hidden]),main textarea')).some(field=>field.value!==field.defaultValue) &&
    !window.confirm(tr('Sayfa yenilenecek. Kaydedilmemiş değişiklikler kaybolabilir. Devam edilsin mi?'))){
    select.value=language
    return
  }
  localStorage.setItem('bk-language',code)
  location.reload()
}
