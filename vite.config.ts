import {fileURLToPath} from 'node:url'
import {readFileSync} from 'node:fs'
import {defineConfig, type Plugin} from 'vite'
import laravel from 'laravel-vite-plugin'
import vue from '@vitejs/plugin-vue'
import tailwind from '@tailwindcss/vite'

// Media queries cannot resolve CSS variables in browsers.
const tokens = new URL('./resources/css/tokens.css',import.meta.url)
const breakpoints:Plugin = {
  name:'bkstok-breakpoints',
  enforce:'pre',
  transform(source,id){
    if(!/\.(css|vue)$/.test(id) || !source.includes('var(--breakpoint-')) return
    this.addWatchFile(fileURLToPath(tokens))
    const values = new Map(Array.from(readFileSync(tokens,'utf8').matchAll(/(--breakpoint-\d+):\s*(\d+px);/g),m=>[m[1],m[2]]))
    return source.replace(/var\((--breakpoint-\d+)\)/g,(_,name)=>{
      const value = values.get(name)
      if(!value) throw new Error('Missing breakpoint '+name)
      return value
    })
  }
}
export default defineConfig({
  plugins:[
    breakpoints,
    laravel({input:['resources/js/main.ts'],refresh:true}),
    vue({template:{transformAssetUrls:{includeAbsolute:false}}}),
    tailwind()
  ]
})
