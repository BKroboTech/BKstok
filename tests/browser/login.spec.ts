import {test,expect} from '@playwright/test'

for (const width of [320,1440]) {
  test('Giriş ve tema '+width,async ({page})=>{
    await page.setViewportSize({width,height:850})
    await page.goto('/')
    await expect(page.getByLabel('Kullanıcı adı')).toBeVisible()
    await page.getByRole('button',{name:'Doğrulama cihazımı kaybettim'}).click()
    await expect(page.getByLabel('Kurtarma kodu')).toBeVisible()
    await expect(page.getByRole('button',{name:'Yeni cihaz kur'})).toBeVisible()
    await page.getByRole('button',{name:'Normal girişe dön'}).click()
    await expect(page.getByLabel('Kurtarma kodu')).toHaveCount(0)
    for(const name of ['Koyu','Açık']){
      await page.getByRole('button',{name,exact:true}).click()
      await expect(page.locator('.page')).toHaveAttribute('data-theme',name)
      expect(await page.evaluate(()=>document.documentElement.scrollWidth)).toBeLessThanOrEqual(width)
    }
    await page.reload()
    await expect(page.locator('.page')).toHaveAttribute('data-theme','Açık')
    const response=await page.request.post('/login',{headers:{Accept:'application/json'}})
    expect(response.status()).toBe(419)
  })
}
