import { expect, test } from '@playwright/test'
import { accounts, login, logout, openModule, runId } from '../support/app'

/**
 * E2E-03 — RF06 / UC-T03 / RNF04: o administrador cadastra uma unidade, a
 * operação aparece na trilha de auditoria, e o morador não alcança a tela nem
 * a rota.
 */
test('E2E-03: administrador cadastra unidade, auditoria registra, morador não acessa', async ({ page }) => {
  const code = `E2E-${runId}`

  await test.step('administrador cadastra a unidade', async () => {
    await login(page, accounts.admin)
    await openModule(page, 'Unidades')
    await page.getByRole('button', { name: 'Nova unidade' }).click()
    const form = page.getByRole('form', { name: 'Nova unidade' })
    await form.getByLabel('Código').fill(code)
    await form.getByLabel('Número').fill('901')
    await form.getByLabel('Bloco (opcional)').fill('E2E')
    await form.getByRole('button', { name: 'Salvar unidade' }).click()
    await expect(page.getByText(`Código: ${code}`)).toBeVisible()
  })

  await test.step('a auditoria registra quem cadastrou', async () => {
    await openModule(page, 'Relatórios')
    await page.getByRole('button', { name: 'Auditoria', exact: true }).click()
    await page.getByLabel('Entidade').selectOption('unit')
    await page.getByRole('button', { name: 'Aplicar filtros' }).click()
    const row = page.getByRole('row').filter({ hasText: 'Administrador CondoVale' }).filter({ hasText: 'Unidade cadastrada' }).first()
    await expect(row).toBeVisible()
    await expect(row).toContainText('Administrador')
    await logout(page)
  })

  await test.step('morador não vê a tela nem consegue usar a rota', async () => {
    await login(page, accounts.resident2)
    const nav = page.locator('nav')
    await expect(nav.getByRole('button', { name: 'Unidades', exact: true })).toHaveCount(0)
    await expect(nav.getByRole('button', { name: 'Usuários', exact: true })).toHaveCount(0)
    const status = await page.evaluate(async () => (await fetch('/api/units', {
      method: 'POST',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
      body: JSON.stringify({ code: 'INVASOR-1', number: '1' }),
    })).status)
    expect(status).toBe(403)
  })
})
