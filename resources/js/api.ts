
import {tr,language} from './locale'
export async function api(path:string,method='GET',data?:unknown){
  const response=await fetch(path,{
    method,cache:'no-store',headers:{'X-BK-Language':language,Accept:'application/json','Content-Type':'application/json',
      'X-CSRF-TOKEN':document.querySelector<HTMLElement>('#app')!.dataset.token!},
    body:data?JSON.stringify(data):undefined
  })
  if([419,423,428].includes(response.status)) location.reload()
  if(!response.ok){
    if(response.status===422 && /\/(categories|locations|stock)(\/|$)/.test(path)){
      const result=await response.json()
      throw Error((result.errors?.structure?.[0] && tr(result.errors.structure[0]))||(path.endsWith('/stock')?tr('Miktarı, birimi ve işlem bilgilerini kontrol edin.'):tr('Ad, kod, alan ve seçim değerlerini kontrol edin.')))
    }
    if(response.status===422 && path.includes('/products')){
      const result=await response.json()
      throw Error(tr(result.errors?.structure?.[0]??"")||tr('Ürün alanlarını, tarihleri ve sayısal değerleri kontrol edin.'))
    }
    const messages:Record<number,string>={
      401:tr('Oturumu ve doğrulama kodunu kontrol edin.'),403:tr('Yetki, parola veya PIN doğrulanamadı.'),
      404:tr('Kayıt bulunamadı.'),409:tr('İşlem süresi doldu veya durum değişti.'),
      422:tr('Alanları kontrol edin. Kullanıcı adı ve e-posta benzersiz olmalıdır.'),
      429:tr('Çok fazla deneme. Bir dakika bekleyin.'),503:tr('E-posta gönderimi yapılandırılmamış.')}
    throw Error(messages[response.status]||tr('İşlem tamamlanamadı.'))
  }
  return response.status===204?null:response.json()
}
