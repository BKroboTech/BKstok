import {test,expect,type Page} from '@playwright/test'

async function login(page:Page,trust=false){
  await page.goto('/')
  await page.getByLabel('Kullanıcı adı').fill('fixtureadmin')
  await page.getByLabel('Parola',{exact:true}).fill(process.env.FIXTURE_PASSWORD!)
  const box=page.getByLabel('Bu cihaza güven')
  await expect(box).not.toBeChecked()
  if(trust){
    await box.check()
    await page.getByLabel('Cihaz adı').fill('Ev tarayıcı')
  }
  await page.getByRole('button',{name:'Giriş yap'}).click()
  await expect(page.getByText('Envanterlerim')).toBeVisible()
}

test('F5 korunur, yeni sekme parola ister',async({page,context})=>{
  await login(page)
  await page.reload()
  await expect(page.getByText('Envanterlerim')).toBeVisible()
  const next=await context.newPage()
  await next.goto('/')
  await expect(next.getByLabel('Kullanıcı adı')).toBeVisible()
  expect((await next.request.get('/api/inventories',{headers:{Accept:'application/json'}})).status()).toBe(401)
})

test('Kalıcı cihaz, oturum çerezi silinince geri gelir ve kaldırılabilir',async({page,context})=>{
  await login(page,true)
  const keep=(await context.cookies()).filter(c=>c.name==='bk_device')
  expect(keep[0].httpOnly).toBe(true)
  await context.clearCookies()
  await context.addCookies(keep)
  await page.goto('/')
  await page.getByRole('button',{name:'Hesap güvenliği'}).click()
  await page.getByText(/Güvenilir cihazlar/).click()
  await expect(page.getByText(/Ev tarayıcı/)).toBeVisible()
  await page.getByLabel('Mevcut parola').fill(process.env.FIXTURE_PASSWORD!)
  await page.getByText('Güveni kaldır',{exact:true}).click()
  await expect(page.getByLabel('Kullanıcı adı')).toBeVisible()
  await context.addCookies(keep)
  await page.goto('/')
  await expect(page.getByLabel('Kullanıcı adı')).toBeVisible()
})
