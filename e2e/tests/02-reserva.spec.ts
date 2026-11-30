import { expect, test } from '@playwright/test'
import { accounts, isoDate, login, openModule } from '../support/app'

/**
 * E2E-02 — UC08 / RF03 / RN01: o morador consulta a disponibilidade, reserva
 * um período e cancela a própria reserva.
 *
 * A data é calculada a partir de hoje, para o teste não depender do dia em
 * que roda: dez dias à frente, sempre no futuro e no máximo um mês adiante.
 */
test('E2E-02: morador reserva a churrasqueira e cancela a reserva', async ({ page }) => {
  const today = new Date()
  const day = new Date(today.getFullYear(), today.getMonth(), today.getDate() + 10)
  const shown = new Intl.DateTimeFormat('pt-BR', { day: '2-digit', month: 'short', year: 'numeric' }).format(day)

  await test.step('morador abre a agenda e escolhe a área e o dia', async () => {
    await login(page, accounts.resident)
    await openModule(page, 'Reservas')
    await page.getByRole('button', { name: /Nova reserva/ }).click()
    await page.getByLabel('Área comum').selectOption({ label: 'Churrasqueira Externa' })
    if (day.getMonth() !== today.getMonth()) {
      await page.getByRole('button', { name: 'Próximo mês' }).click()
    }
    await page.getByRole('gridcell', { name: new RegExp(`^${isoDate(day)}, Disponível`) }).click()
    await page.getByRole('button', { name: 'Registrar reserva' }).click()
  })

  await test.step('morador escolhe o período e solicita', async () => {
    await expect(page.getByRole('radio', { name: 'Por horário' })).toBeChecked()
    await page.getByRole('button', { name: '14:00 – 14:30' }).click()
    await page.getByRole('button', { name: '14:30 – 15:00' }).click()
    const submit = page.getByRole('button', { name: 'Solicitar reserva' })
    await expect(submit).toBeEnabled()
    await submit.click()
    await expect(page.getByRole('button', { name: /14:00 – 14:30/ })).toContainText(/ocupado/i)
  })

  const reservation = page.locator('article').filter({ hasText: 'Churrasqueira Externa' }).filter({ hasText: shown })

  await test.step('a reserva aparece confirmada na agenda', async () => {
    await page.getByRole('button', { name: '← Minhas reservas' }).click()
    await expect(reservation).toBeVisible()
    await expect(reservation).toContainText('Confirmada')
    await expect(reservation).toContainText('14:00 – 15:00')
  })

  await test.step('morador cancela a reserva', async () => {
    page.once('dialog', dialog => dialog.accept())
    await reservation.getByRole('button', { name: 'Cancelar reserva' }).click()
    await expect(reservation).toContainText('Cancelada')
    await page.getByRole('tab', { name: /Canceladas/ }).click()
    await expect(reservation).toBeVisible()
  })
})
