import { expect, type Locator, type Page } from '@playwright/test'

export async function presentation(page: Page) {
  const delay = Number(process.env.E2E_DELAY_MS ?? 650)
  if (!Number.isFinite(delay) || delay < 0) throw new Error('E2E_DELAY_MS deve ser um número positivo ou zero')
  await page.addInitScript(() => {
    document.addEventListener('DOMContentLoaded', () => {
      const cursor = document.createElement('div')
      cursor.id = 'demo-cursor'
      cursor.innerHTML = '<svg width="28" height="34" viewBox="0 0 28 34"><path d="M3 2 L3 26 L10 20 L16 32 L21 29 L15 18 L25 18 Z" fill="#0A7B7B" stroke="white" stroke-width="2"/></svg>'
      Object.assign(cursor.style, { position: 'fixed', left: '0', top: '0', zIndex: '2147483647', pointerEvents: 'none', filter: 'drop-shadow(0 2px 3px #0008)' })
      document.body.append(cursor)
      document.addEventListener('mousemove', event => { cursor.style.transform = `translate(${event.clientX}px, ${event.clientY}px)` })
      document.addEventListener('mousedown', () => { cursor.animate([{ scale: '1' }, { scale: '0.75' }, { scale: '1' }], { duration: 350 }) })
    })
  })
  page.on('dialog', dialog => dialog.accept())
  const pause = () => page.waitForTimeout(delay)
  async function point(target: Locator) {
    await expect(target).toBeVisible()
    await target.scrollIntoViewIfNeeded()
    const box = await target.boundingBox()
    if (!box) throw new Error('Elemento sem posição para demonstrar')
    await page.mouse.move(box.x + box.width / 2, box.y + box.height / 2, { steps: delay ? 24 : 1 })
    await pause()
  }
  async function click(target: Locator) { await point(target); await target.click(); await pause() }
  async function fill(target: Locator, value: string) {
    await click(target)
    await target.fill('')
    await target.pressSequentially(value, { delay: delay ? 35 : 0 })
    await pause()
  }
  async function select(target: Locator, label: string) { await point(target); await target.selectOption({ label }); await pause() }
  const button = (name: string) => page.getByRole('button', { name, exact: true })
  const nav = (name: string) => click(page.locator('.sidebar').getByRole('button', { name, exact: true }))
  async function login(role: string) {
    await click(button(role))
    await click(button('Entrar no CondoVale'))
    await expect(page.locator('.sidebar')).toBeVisible()
    await pause()
  }
  return { click, fill, select, button, nav, login, pause }
}
