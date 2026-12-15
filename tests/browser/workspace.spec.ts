import {checkTableImport} from './tableImport'
import {test,expect} from '@playwright/test'

test('Envanter paneli, duyarlı menü ve salt okunur görünüm',async({page})=>{
  await page.goto('/')
  const button=(name:string)=>page.getByRole('button',{name,exact:true})
  await page.getByLabel('Kullanıcı adı').fill('fixtureadmin')
  await page.getByLabel('Parola',{exact:true}).fill(process.env.FIXTURE_PASSWORD!)
  await button('Giriş yap').click()
  await expect(page.locator('.metrics')).toBeVisible()
  for(const width of [320,375,768,960,1440,1920]){
    await page.setViewportSize({width,height:900})
    await button(width<960?'Koyu':'Açık').click()
    await page.evaluate(()=>document.fonts.ready)
    await expect(page.locator('.ring b')).toHaveCSS('background-color',width<960?'rgb(20, 36, 59)':'rgb(255, 255, 255)')
    expect(await page.evaluate(()=>document.documentElement.scrollWidth)).toBeLessThanOrEqual(width)
    await expect(button('Ürün ekle')).toBeVisible()
    if(width===375||width===1440)await page.screenshot({path:'.tools/panel-'+width+'.png'})
    if(width>=960){
      const toggle=button('Yan menüyü daralt veya genişlet')
      await toggle.click()
      await expect(toggle).toHaveAttribute('aria-expanded','false')
      await toggle.click()
    }
  }
  await page.keyboard.press('Control+k')
  await expect(page.getByLabel('Stokta ara')).toBeFocused()
  await page.getByLabel('Stokta ara').fill('olmayan-fixture-987')
  await expect(page.getByText('Eşleşen ürün yok.')).toBeVisible()
  await button('Filtreleri temizle').click()
  await button('Kart görünümü').click()
  await expect(page.locator('.stock-cards')).toHaveCount(1)
  await button('Liste görünümü').click()
  await page.setViewportSize({width:375,height:850})
  await button('Diğer').click()
  await expect(button('Menüyü kapat')).toBeVisible()
  await page.keyboard.press('Escape')
  await expect(button('Menüyü kapat')).toHaveCount(0)
  await button('Envanter').click()
  await expect(page.getByLabel('Ürün ara')).toBeVisible()
  await button('Ana Sayfa').click()
  await expect(page.locator('.metrics')).toBeVisible()
  for(const [name,selector] of [['Ürünler','.products'],['Stok','.stock'],['Depolama','.structure'],['Raporlar','.report'],['Kullanıcılar','.identity h1'],['Hesap güvenliği','.identity h1']]){
    await button(name).click()
    await expect(page.locator(selector).first()).toBeVisible()
    for(const width of [320,1440]){
      await page.setViewportSize({width,height:900})
      await button(width===320?'Koyu':'Açık').click()
      expect(await page.evaluate(()=>document.documentElement.scrollWidth),name).toBeLessThanOrEqual(width)
    }
    await button('Ana Sayfa').click()
    await expect(page.locator('.metrics')).toBeVisible()
    await page.setViewportSize({width:375,height:850})
  }
  await test.step('Mobil tablo eşleştirme, hata raporu ve taslak onayı',()=>checkTableImport(page))
  await page.route('**/inventories/*/stock?overview=1',async route=>{
    const totals={level:'normal',available:'1',reserved:'0'}
    const products=Array.from({length:9},(_,i)=>({id:i+1,code:'T'+i,name:'Deneme '+i,unit:'adet',totals,balances:[{location_id:1}]}))
    await route.fulfill({json:{products,locations:[{id:1,path:'Test rafı'}],trend:{},actions:[],admin:false}})
  })
  await page.route('**/api/inventories',async route=>{
    const response=await route.fetch()
    const items=await response.json()
    await route.fulfill({json:items.map((item:object)=>({...item,role:'viewer',abilities:[]}))})
  })
  await page.reload()
  await expect(page.locator('.metrics')).toBeVisible()
  await expect(page.locator('button.inventory-line')).toHaveCount(8)
  await button('Sonraki sayfa').click()
  await expect(page.locator('button.inventory-line')).toHaveCount(1)
  await page.getByLabel('Konuma göre süz').selectOption('1')
  await expect(page.locator('button.inventory-line')).toHaveCount(8)
  await page.getByLabel('Stok durumuna göre süz').selectOption('empty')
  await expect(page.locator('button.inventory-line')).toHaveCount(0)
  await expect(button('Ürün ekle')).toHaveCount(0)
  await expect(button('Kullanıcılar')).toHaveCount(0)
})
