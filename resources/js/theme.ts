// Store the resolved value in exported data, never a CSS reference.
export function defaultColor(){
  return getComputedStyle(document.documentElement).getPropertyValue('--primary').trim().toUpperCase()
}
