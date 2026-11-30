import { expect, test } from '@playwright/test'
import { resolve } from 'node:path'
import { accounts, login, logout, openModule, runId } from '../support/app'
import { root } from '../support/environment'

/**
 * E2E-01 — UC04 a UC06 / RF04: o ciclo completo de uma ocorrência, com quatro
 * perfis, pela interface de produção falando com a API real.
 */
test('E2E-01: morador abre ocorrência com imagem, síndico encaminha, funcionário conclui', async ({ page }) => {
  const title = `Vazamento no hall do bloco B (E2E ${runId})`
  const occurrence = page.getByRole('button', { name: new RegExp(title.replace(/[()]/g, '\\$&')) })
  const dialog = page.getByRole('dialog', { name: 'Detalhes da ocorrência' })

  await test.step('morador registra a ocorrência', async () => {
    await login(page, accounts.resident)
    await openModule(page, 'Ocorrências')
    await page.getByRole('button', { name: 'Nova ocorrência' }).click()
    await page.getByLabel('Título').fill(title)
    await page.getByLabel('Tipo de ocorrência').selectOption({ label: 'Manutenção predial' })
    await page.getByLabel('Descrição').fill('Água escorrendo do teto perto do elevador desde a manhã.')
    await page.getByRole('button', { name: 'Registrar ocorrência' }).click()
    // The form stays open, emptied, with the confirmation; it covers the list.
    await expect(page.getByText('Ocorrência registrada com sucesso.')).toBeVisible()
    await page.getByRole('button', { name: 'Cancelar', exact: true }).click()
    await expect(occurrence).toBeVisible()
    await expect(occurrence).toContainText('Aberta')
  })

  await test.step('morador anexa uma imagem', async () => {
    await occurrence.click()
    await expect(dialog).toBeVisible()
    await expect(dialog.getByText('Nenhum anexo.')).toBeVisible()
    await dialog.locator('input[type="file"]').setInputFiles(resolve(root, 'e2e', 'fixtures', 'ocorrencia.png'))
    await expect(dialog.getByText('Nenhum anexo.')).toBeHidden()
    await dialog.getByRole('button', { name: 'Fechar', exact: true }).click()
    await logout(page)
  })

  await test.step('síndico inicia a análise e encaminha ao funcionário', async () => {
    await login(page, accounts.syndic)
    await openModule(page, 'Ocorrências')
    await occurrence.click()
    await dialog.getByRole('button', { name: 'Iniciar análise' }).click()
    await expect(dialog.getByText('Em análise').first()).toBeVisible()
    // DEF-20: each change replaces the list row with the API answer, and the
    // answer to "Iniciar análise" came without the type: the category vanished.
    await expect(occurrence).toContainText('Manutenção predial')
    await dialog.getByLabel('Responsável pela ocorrência').selectOption({ label: 'Funcionário CondoVale' })
    await dialog.getByRole('button', { name: 'Encaminhar' }).click()
    await expect(dialog.getByText('Atribuída').first()).toBeVisible()
    await dialog.getByRole('button', { name: 'Fechar', exact: true }).click()
    await logout(page)
  })

  await test.step('funcionário põe em andamento e finaliza', async () => {
    await login(page, accounts.employee)
    await openModule(page, 'Ocorrências')
    await occurrence.click()
    await dialog.getByRole('button', { name: 'Atualizar para em andamento' }).click()
    await expect(dialog.getByText('Em andamento').first()).toBeVisible()
    await dialog.getByPlaceholder('Descreva a conclusão do atendimento').fill('Registro do sexto andar fechado e calha desentupida.')
    await dialog.getByRole('button', { name: 'Finalizar atendimento' }).click()
    await expect(dialog.getByText('Concluída').first()).toBeVisible()
    await dialog.getByRole('button', { name: 'Fechar', exact: true }).click()
    await logout(page)
  })

  await test.step('morador vê a ocorrência concluída e o histórico completo', async () => {
    await login(page, accounts.resident)
    await openModule(page, 'Ocorrências')
    await expect(occurrence).toContainText('Concluída')
    await occurrence.click()
    for (const status of ['Aberta', 'Em análise', 'Atribuída', 'Em andamento', 'Concluída']) {
      await expect(dialog.getByText(status, { exact: true }).first()).toBeVisible()
    }
  })
})
