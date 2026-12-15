import config from './playwright.config'

// Dedicated fixture database and login throttle window for device replacement.
export default {...config,testMatch:'**/recovery.e2e.ts'}
