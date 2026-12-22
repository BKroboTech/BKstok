import {defineConfig,devices} from '@playwright/test'
import base from './playwright.config'

export default defineConfig({
  ...base,
  use:{baseURL:base.use?.baseURL},
  outputDir:'.tools/mobile-results',
  testMatch:'languages.spec.ts',
  projects:[
    {name:'iOS WebKit emulation',use:{...devices['iPhone 13'],browserName:'webkit'}},
    {name:'Android Chromium emulation',use:{...devices['Pixel 7'],browserName:'chromium',channel:process.platform==='win32'?'msedge':undefined}}
  ]
})
