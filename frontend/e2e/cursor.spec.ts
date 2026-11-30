import { expect, test } from '@playwright/test'
import { presentation } from './demo'

test('a ponta do cursor permanece no clique durante toda a animação', async ({ page }) => {
  const { click } = await presentation(page)
  await page.goto('data:text/html,<button style="position:absolute;left:900px;top:650px;width:120px;height:60px">Alvo</button>')
  await page.evaluate(() => {
    const button = document.querySelector('button')!
    for (const event of ['pointermove', 'pointerdown', 'mousemove', 'mousedown']) {
      button.addEventListener(event, event => event.stopPropagation())
    }
    button.addEventListener('click', event => {
      button.dataset.x = String(event.clientX)
      button.dataset.y = String(event.clientY)
    })
  })
  await click(page.getByRole('button', { name: 'Alvo' }))
  const position = await page.locator('button').evaluate(button => ({ x: Number(button.dataset.x), y: Number(button.dataset.y) }))
  expect(position).toEqual({ x: 960, y: 680 })
  await page.mouse.down()
  const offsets = await page.evaluate(async ({ x, y }) => {
    const offsets: number[] = []
    const start = performance.now()
    do {
      await new Promise(requestAnimationFrame)
      const arrow = document.querySelector<SVGSVGElement>('#demo-cursor svg')!
      const tip = new DOMPoint(3, 2).matrixTransform(arrow.getScreenCTM()!)
      offsets.push(Math.abs(tip.x - x), Math.abs(tip.y - y))
    } while (performance.now() - start < 400)
    return offsets
  }, position)
  await page.mouse.up()
  expect(Math.max(...offsets)).toBeLessThan(0.5)
})
