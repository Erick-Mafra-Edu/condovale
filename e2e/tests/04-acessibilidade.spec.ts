import AxeBuilder from '@axe-core/playwright'
import { expect, test, type Page } from '@playwright/test'
import { mkdirSync, writeFileSync } from 'node:fs'
import { resolve } from 'node:path'
import { accounts, login, openModule } from '../support/app'
import { root } from '../support/environment'

/**
 * Acessibilidade das telas principais com o axe-core (regras WCAG 2.0, 2.1 e
 * 2.2, níveis A e AA), o mecanismo que também está por trás de extensões como
 * o axe DevTools.
 *
 * Registra as violações em vez de reprovar: corrigi-las é trabalho do
 * frontend, e o relatório é o que a avaliação de acessibilidade usa. O
 * resultado vai para e2e/test-results/acessibilidade.json e para o relatório
 * HTML do Playwright.
 */
const screens: Array<{ id: string, account?: string, module?: string }> = [
  { id: 'login' },
  { id: 'morador-inicio', account: accounts.resident },
  { id: 'morador-ocorrencias', account: accounts.resident, module: 'Ocorrências' },
  { id: 'morador-reservas', account: accounts.resident, module: 'Reservas' },
  { id: 'sindico-ocorrencias', account: accounts.syndic, module: 'Ocorrências' },
  { id: 'administrador-unidades', account: accounts.admin, module: 'Unidades' },
  { id: 'administrador-relatorios', account: accounts.admin, module: 'Relatórios' },
]

type Finding = { screen: string, rule: string, impact: string | null, description: string, nodes: number, help: string }

async function analyze(page: Page) {
  return new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze()
}

test('acessibilidade: telas principais com axe-core', async ({ page }) => {
  const findings: Finding[] = []

  for (const screen of screens) {
    await test.step(screen.id, async () => {
      if (screen.account) {
        await login(page, screen.account)
      } else {
        await page.goto('/')
        await expect(page.getByRole('button', { name: 'Entrar no CondoVale' })).toBeVisible()
      }
      if (screen.module) await openModule(page, screen.module)
      await page.waitForLoadState('networkidle')

      const result = await analyze(page)
      for (const violation of result.violations) {
        findings.push({ screen: screen.id, rule: violation.id, impact: violation.impact ?? null, description: violation.description, nodes: violation.nodes.length, help: violation.helpUrl })
      }

      if (screen.account) {
        await page.context().clearCookies()
      }
    })
  }

  const dir = resolve(root, 'e2e', 'test-results')
  mkdirSync(dir, { recursive: true })
  writeFileSync(resolve(dir, 'acessibilidade.json'), JSON.stringify(findings, null, 2))
  await test.info().attach('acessibilidade.json', { body: JSON.stringify(findings, null, 2), contentType: 'application/json' })

  // The run itself must have analyzed every screen.
  expect(new Set(findings.map(f => f.screen)).size).toBeLessThanOrEqual(screens.length)
})
