import {type Page,expect} from '@playwright/test'
import {randomUUID} from 'node:crypto'

export async function checkTableImport(page:Page){
  await page.setViewportSize({width:320,height:850})
  const button=(name:string)=>page.getByRole('button',{name,exact:true})
  await expect(button('Ürünler')).toBeVisible()
  const token=await page.locator('#app').getAttribute('data-token')
  const res=await page.request.post('/api/workspaces/1/inventories/1/categories',{
    headers:{'X-CSRF-TOKEN':token!,Accept:'application/json'},
    data:{name:'Tablo testi',parent_id:null,request_id:randomUUID(),icon:'Cpu',color:'#0D70B0',tags:[],fields:[]}
  })
  expect(res.ok()).toBeTruthy()
  const category=String((await res.json()).id)
  await button('Ürünler').click()
  await button('Tablodan içe aktar').click()
  const upload=async(rows:string)=>{
    await page.getByLabel('Ürün tablosu').setInputFiles({name:'test.csv',mimeType:'text/csv',buffer:Buffer.from('Başlık;Barkod\n'+rows)})
    await page.getByLabel('Başlık eşleştirmesi').selectOption('name')
    await page.getByLabel('Boş kategori için').selectOption(category)
    await button('Aktarımı önizle').click()
  }
  await upload('Parça A;001\nParça B;001')
  await expect(page.getByText(/Dosyada tekrar/)).toBeVisible()
  await expect(button('Taslakları oluştur')).toHaveCount(0)
  await upload('Parça A;001\nParça B;002')
  await expect(button('Taslakları oluştur')).toBeDisabled()
  await page.getByLabel('Varsayılan ürün türü').selectOption('asset')
  await expect(button('Taslakları oluştur')).toHaveCount(0)
  await button('Aktarımı önizle').click()
  await page.getByLabel(/taslak olarak oluşturulmasını/).check()
  expect(await page.evaluate(()=>document.documentElement.scrollWidth)).toBeLessThanOrEqual(320)
  await button('Taslakları oluştur').click()
  await expect(page.getByText('2 ürün taslağı oluşturuldu.')).toBeVisible()
  await expect(page.locator('.product-row').filter({hasText:'Parça A'})).toContainText('Taslak')
  await button('Ana Sayfa').click()
  await expect(page.locator('.metrics')).toBeVisible()
}
