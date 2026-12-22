import {test,expect,chromium} from '@playwright/test'

test('PWA kurulumu, oturum ve çevrimdışı gizlilik',async({},testInfo)=>{
  const context=await chromium.launchPersistentContext('',{
    channel:process.platform==='win32'?'msedge':undefined,baseURL:testInfo.project.use.baseURL
  })
  try{
  const page=context.pages()[0]||await context.newPage()
  test.setTimeout(60000)
  await page.setViewportSize({width:320,height:720})
  const home=await page.goto('/')
  expect(home?.headers()['cache-control']).toContain('no-store')
  await expect(page.locator('link[rel=manifest]')).toHaveAttribute('href','/manifest.webmanifest')
  await expect(page.locator('meta[name="apple-mobile-web-app-status-bar-style"]')).toHaveAttribute('content','default')
  const checkTop=async()=>{
    for(const inset of [0,54,62]){
      await page.evaluate(px=>document.documentElement.style.setProperty('--safe-top',px+'px'),inset)
      const header=page.locator('.page:visible > header')
      await expect(header).toHaveCSS('padding-top','24px')
      expect(await header.evaluate(el=>el.getBoundingClientRect().top+scrollY)).toBeGreaterThanOrEqual(inset)
    }
    await page.evaluate(()=>document.documentElement.style.removeProperty('--safe-top'))
  }
  await checkTop()
  const appleIcon='/icons/bkstok-ios-180.png'
  await expect(page.locator('link[rel=apple-touch-icon]')).toHaveAttribute('href',appleIcon)
  const icon=await page.request.get(appleIcon)
  expect(icon.ok()).toBeTruthy()
  expect((await icon.body()).equals(await (await page.request.get('/apple-touch-icon.png')).body())).toBeTruthy()
  const manifest=await (await page.request.get('/manifest.webmanifest')).json()
  expect(manifest).toMatchObject({name:'BKstok',scope:'/',start_url:'/',display:'standalone',lang:'tr'})
  for(const icon of manifest.icons){
    const size=await page.evaluate(async src=>{
      const img=new Image()
      img.src=src
      await img.decode()
      return img.naturalWidth+'x'+img.naturalHeight
    },icon.src)
    expect(size).toBe(icon.sizes)
  }
  await page.evaluate(async()=>{await navigator.serviceWorker.ready})
  await page.waitForFunction(()=>!!navigator.serviceWorker.controller)
  const client=await context.newCDPSession(page)
  const check=await client.send('Page.getInstallabilityErrors')
  expect(check.installabilityErrors).toEqual([])
  await page.getByLabel('Kullanıcı adı').fill('fixtureadmin')
  await page.getByLabel('Parola',{exact:true}).fill(process.env.FIXTURE_PASSWORD!)
  await page.getByLabel('Bu cihaza güven').check()
  await page.getByLabel('Cihaz adı').fill('PWA')
  await page.getByRole('button',{name:'Giriş yap'}).click()
  await expect(page.getByText('Envanterlerim')).toBeVisible()
  await checkTop()
  const visibility=async(hidden:boolean)=>page.evaluate(value=>{
    Object.defineProperty(document,'hidden',{value,configurable:true})
    document.dispatchEvent(new Event('visibilitychange'))
  },hidden)
  await visibility(true)
  await expect(page.getByText('Envanterlerim')).toBeHidden()
  await expect(page.getByText('Oturum kontrol ediliyor…')).toBeVisible()
  await page.route('**/api/inventories',route=>route.abort(),{times:1})
  await visibility(false)
  await expect(page.getByText(/Oturum doğrulanamadı/)).toBeVisible()
  await expect(page.getByText('Deneme',{exact:true})).toBeHidden()
  await page.getByRole('button',{name:'Tekrar kontrol et'}).click()
  await expect(page.getByText('Envanterlerim')).toBeVisible()
  await page.evaluate(()=>Reflect.deleteProperty(document,'hidden'))
  const other=await context.newPage()
  await other.goto('/')
  await expect(other.getByText('Envanterlerim')).toBeVisible()
  const privateResult=await page.evaluate(async()=>{
    const r=await fetch('/api/inventories')
    return [r.status,r.headers.get('cache-control'),await caches.keys()]
  })
  expect(privateResult).toEqual([200,expect.stringContaining('no-store'),[]])
  await context.setOffline(true)
  await expect(page.getByText('Bağlantı yok')).toBeVisible()
  await expect(page.getByText('Deneme',{exact:true})).toHaveCount(0)
  expect(await page.content()).not.toMatch(/fixtureadmin|data-token/)
  await page.waitForFunction(()=>!!navigator.serviceWorker.controller)
  await page.goto('/')
  await expect(page.getByRole('heading',{name:'Bağlantı yok'})).toBeVisible()
  expect(await page.content()).not.toMatch(/fixtureadmin|Deneme|data-token/)
  await page.reload()
  await expect(page.getByRole('heading',{name:'Bağlantı yok'})).toBeVisible()
  await expect(other.getByText('Bağlantı yok')).toBeVisible()
  await context.setOffline(false)
  await expect(other.getByText('Envanterlerim')).toBeVisible()
  await page.getByText('Yeniden dene').click()
  await expect(page.getByText('Envanterlerim')).toBeVisible()
  await expect(other.getByText('Envanterlerim')).toBeVisible()
  await page.getByRole('button',{name:'Çıkış',exact:true}).click()
  for(const tab of [page,other]){
    await expect(tab.getByLabel('Kullanıcı adı')).toBeVisible()
    await expect(tab.getByText('Envanterlerim')).toHaveCount(0)
    expect(await tab.evaluate(()=>caches.keys())).toEqual([])
  }
  expect((await page.request.get('/api/inventories',{headers:{Accept:'application/json'}})).status()).toBe(401)
  await context.setOffline(true)
  await page.waitForFunction(()=>!!navigator.serviceWorker.controller)
  await page.goto('/')
  await expect(page.getByRole('heading',{name:'Bağlantı yok'})).toBeVisible()
  expect(await page.content()).not.toMatch(/fixtureadmin|Deneme|data-token/)
  await page.reload()
  await expect(page.getByRole('heading',{name:'Bağlantı yok'})).toBeVisible()
  await context.setOffline(false)
  }finally{await context.close()}
})

test('Bağımsız görünüm ve yatay mobil ekran',async({browser,baseURL})=>{
  const context=await browser.newContext({baseURL,isMobile:true,hasTouch:true,viewport:{width:390,height:844}})
  try{
    await context.addInitScript(()=>Object.defineProperty(navigator,'standalone',{value:true}))
    const page=await context.newPage()
    await page.goto('/')
    await expect(page.getByLabel('Kullanıcı adı')).toBeVisible()
    await expect(page.getByRole('button',{name:'BKstok’u yükle'})).toHaveCount(0)
    await page.getByRole('button',{name:'Doğrulama cihazımı kaybettim'}).tap()
    await page.getByLabel('Kullanıcı adı').fill('fixture')
    await page.setViewportSize({width:844,height:390})
    await expect(page.getByLabel('Kullanıcı adı')).toHaveValue('fixture')
    await expect(page.getByLabel('Kurtarma kodu')).toBeVisible()
    expect(await page.evaluate(()=>document.documentElement.scrollWidth)).toBeLessThanOrEqual(844)
    await page.getByRole('button',{name:'Normal girişe dön'}).tap()
    await expect(page.getByLabel('Kurtarma kodu')).toHaveCount(0)
  }finally{await context.close()}
})

for(const width of [375,412,1920]){
  test('PWA görünüm ve dokunma alanları '+width,async({browser,baseURL})=>{
    const context=await browser.newContext({baseURL,viewport:{width,height:860},hasTouch:width<500,isMobile:width<500,colorScheme:'dark'})
    try{
      const page=await context.newPage()
      await page.goto('/')
      await expect(page.getByLabel('Kullanıcı adı')).toBeVisible()
      await expect(page.getByRole('button',{name:'BKstok’u yükle'})).toBeVisible()
      await page.evaluate(()=>document.fonts.ready)
      expect(await page.evaluate(()=>document.documentElement.scrollWidth)).toBeLessThanOrEqual(width)
      for(const button of await page.getByRole('button').all()){
        const box=await button.boundingBox()
        expect(box!.height).toBeGreaterThanOrEqual(44)
        expect(box!.width).toBeGreaterThanOrEqual(44)
      }
    }finally{await context.close()}
  })
}

for(const code of ['en','de']){
  test('Offline language '+code,async({page,context})=>{
    await page.addInitScript(lang=>localStorage.setItem('bk-language',lang),code)
    await page.goto('/')
    await page.waitForFunction(()=>!!navigator.serviceWorker.controller)
    await context.setOffline(true)
    try{
      await page.reload()
      await expect(page.locator('html')).toHaveAttribute('lang',code)
      await expect(page.getByRole('heading')).toHaveText('Offline')
      await expect(page.getByRole('link')).toHaveText(code==='en'?'Retry':'Erneut versuchen')
    }finally{
      await context.setOffline(false)
    }
  })
}
