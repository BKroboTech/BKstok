const catalog = {"tr":["Bağlantı yok","Envanterinizi görüntülemek için internete bağlanın.","Yeniden dene"],"en":["Offline","Connect to the internet to view your inventory.","Retry"],"de":["Offline","Stellen Sie eine Internetverbindung her, um Ihr Inventar anzuzeigen.","Erneut versuchen"]}
const code = new URL(self.location.href).searchParams.get('lang')
const language = code === 'en' || code === 'de' ? code : 'tr'
const [title,message,retry] = catalog[language]
// BKstok özel kayıtları ve oturumlu HTML yanıtlarını saklamaz.
const offline = `<!doctype html><html lang="${language}"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="#0D70B0"><title>BKstok · ${title}</title>
<style>body{margin:0;min-height:100dvh;display:grid;place-items:center;background:#0c1929;color:#f5f9ff;font:16px/1.6 system-ui}
main{max-width:26rem;margin:1.5rem;border-top:4px solid #ff881c;padding:1.25rem;background:#14243b;border-radius:18px}
h1{font-size:1.45rem}p{color:#b2c4d5}a{display:inline-block;padding:.8rem 1.2rem;background:#0d70b0;color:white;border-radius:12px;text-decoration:none}</style>
</head><body><main><strong>BKstok</strong><h1>${title}</h1><p>${message}</p><a href="/">${retry}</a></main></body></html>`

self.addEventListener('activate',event=>event.waitUntil(self.clients.claim()))
self.addEventListener('fetch',event=>{
  const request=event.request
  if(request.method!=='GET'||request.mode!=='navigate')return
  const url=new URL(request.url)
  if(url.origin!==self.location.origin||url.pathname!=='/')return
  event.respondWith(fetch(request,{cache:'no-store'}).catch(()=>new Response(offline,{
    status:200,headers:{'Content-Type':'text/html;charset=utf-8','Cache-Control':'no-store',
      'Content-Security-Policy':"default-src 'none'; style-src 'unsafe-inline'; base-uri 'none'; frame-ancestors 'none'"}
  })))
})
