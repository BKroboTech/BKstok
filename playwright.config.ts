import {defineConfig} from '@playwright/test'
import {randomBytes} from 'node:crypto'
import {resolve} from 'node:path'
import {mkdirSync,writeFileSync} from 'node:fs'

process.env.FIXTURE_PASSWORD ??= randomBytes(20).toString('hex')
const db=resolve('.tools','browser-'+randomBytes(16).toString('hex')+'.sqlite')
if (!process.env.TEST_WORKER_INDEX) {
  mkdirSync('.tools',{recursive:true})
  writeFileSync(db,'',{flag:'wx'})
}
export default defineConfig({
  testDir:'tests/browser',
  outputDir:'.tools/browser-results',
  use:{baseURL:'http://127.0.0.1:18743',channel:process.platform==='win32'?'msedge':undefined},
  webServer:{
    command:'php tests/browser/fixture.php && php '+(process.platform==='win32'?'-d extension=gd -d extension=exif ':'')+'-S 127.0.0.1:18743 -t public',
    env:{APP_ENV:'local',SESSION_DRIVER:'database',CACHE_STORE:'database',DB_CONNECTION:'sqlite',DB_DATABASE:db,MEDIA_TEST_ROOT:db+'.media',DB_URL:'',FIXTURE_PASSWORD:process.env.FIXTURE_PASSWORD},
    url:'http://127.0.0.1:18743',reuseExistingServer:false
  }
})
