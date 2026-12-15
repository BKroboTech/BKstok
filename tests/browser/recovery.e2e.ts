import {test,expect} from '@playwright/test'
import {createHmac} from 'node:crypto'

function totp(secret:string){
  const bits=Array.from(secret,c=>'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'.indexOf(c).toString(2).padStart(5,'0')).join('')
  const key=Buffer.from(bits.match(/.{8}/g)!.map(byte=>parseInt(byte,2)))
  const counter=Buffer.alloc(8)
  counter.writeBigUInt64BE(BigInt(Math.floor(Date.now()/30000)))
  const mac=createHmac('sha1',key).update(counter).digest()
  return String((mac.readUInt32BE(mac[19]&15)&0x7fffffff)%1000000).padStart(6,'0')
}

test('Cihaz kaybı sonrası yeni uygulama ile giriş',async({page,browser})=>{
  const button=(name:string)=>page.getByRole('button',{name,exact:true})
  const credentials=async()=>{
    await page.getByLabel('Kullanıcı adı').fill('fixtureadmin')
    await page.getByLabel('Parola',{exact:true}).fill(process.env.FIXTURE_PASSWORD!)
  }
  await page.goto('/')
  await credentials()
  await button('Giriş yap').click()
  await button('Hesap güvenliği').click()
  await page.getByLabel('Mevcut parola').fill(process.env.FIXTURE_PASSWORD!)
  await page.getByText('İki aşamalı doğrulama · Kapalı').click()
  await button('Kurulumu başlat').click()
  const secret=await page.locator('details code').innerText()
  await page.getByLabel('Uygulama kodu').fill(totp(secret))
  await button('Doğrulamayı etkinleştir').click()
  const codes=page.locator('dialog li code')
  await expect(codes).toHaveCount(8)
  const saved=await codes.first().innerText()
  await page.evaluate(()=>{
    Object.defineProperty(document,'hidden',{value:true,configurable:true})
    document.dispatchEvent(new Event('visibilitychange'))
  })
  await expect(codes.first()).toBeHidden()
  await page.evaluate(()=>{
    Reflect.deleteProperty(document,'hidden')
    document.dispatchEvent(new Event('visibilitychange'))
  })
  await expect(codes.first()).toBeVisible()
  expect(await codes.first().innerText()===saved).toBeTruthy()
  await button('Kodları sakladım').click()
  await expect(page.locator('dialog[open]')).toHaveCount(0)
  const previous=page
  await expect(previous.getByRole('button',{name:'Hesap güvenliği',exact:true})).toBeVisible()
  expect((await previous.request.get('/api/account',{headers:{Accept:'application/json'}})).status()).toBe(200)
  const replacementContext=await browser.newContext({baseURL:'http://127.0.0.1:18743'})
  page=await replacementContext.newPage()
  await page.goto('/')
  await credentials()
  await button('Doğrulama cihazımı kaybettim').click()
  await page.getByLabel('Kurtarma kodu').fill(saved)
  await button('Yeni cihaz kur').click()
  const replacement=await page.locator('form code').innerText()
  await page.getByLabel('Yeni cihaz kodu').fill(totp(replacement))
  await button('Cihazı doğrula ve giriş yap').click()
  await button('Hesap güvenliği').click()
  await page.getByText('İki aşamalı doğrulama · Açık').click()
  await expect(page.getByText(/Kalan kurtarma kodu sayısı 7/)).toBeVisible()
  expect((await previous.request.get('/api/account',{headers:{Accept:'application/json'}})).status()).toBe(401)
  await replacementContext.close()
})
