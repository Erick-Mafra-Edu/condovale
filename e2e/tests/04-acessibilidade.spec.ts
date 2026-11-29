import AxeBuilder from '@axe-core/playwright'
import { expect, test, type Page } from '@playwright/test'
import { mkdirSync, writeFileSync } from 'node:fs'
import { resolve } from 'node:path'
import { accounts, login, logout, openModule } from '../support/app'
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
// One login per account, then the screens of that account in sequence: the
// login allows five attempts a minute per account.
const visits: Array<{ account: string, screens: Array<{ id: string, module?: string }> }> = [
  { account: accounts.resident2, screens: [{ id: 'morador-inicio' }, { id: 'morador-ocorrencias', module: 'Ocorrências' }, { id: 'morador-reservas', module: 'Reservas' }] },
  { account: accounts.syndic, screens: [{ id: 'sindico-ocorrencias', module: 'Ocorrências' }] },
  { account: accounts.admin, screens: [{ id: 'administrador-unidades', module: 'Unidades' }, { id: 'administrador-relatorios', module: 'Relatórios' }] },
]

type Finding = { screen: string, rule: string, impact: string | null, description: string, nodes: number, help: string }

async function analyze(page: Page) {
  return new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze()
}

test('acessibilidade: telas principais com axe-core', async ({ page }) => {
  const findings: Finding[] = []
  const analyzed: string[] = []

  const record = async (id: string) => {
    await page.waitForLoadState('networkidle')
    const result = await analyze(page)
    analyzed.push(id)
    for (const violation of result.violations) {
      findings.push({ screen: id, rule: violation.id, impact: violation.impact ?? null, description: violation.description, nodes: violation.nodes.length, help: violation.helpUrl })
    }
  }

  await test.step('login', async () => {
    await page.goto('/')
    await expect(page.getByRole('button', { name: 'Entrar no CondoVale' })).toBeVisible()
    await record('login')
  })

  for (const visit of visits) {
    await test.step(visit.account, async () => {
      await login(page, visit.account)
      for (const screen of visit.screens) {
        if (screen.module) await openModule(page, screen.module)
        await record(screen.id)
      }
      await logout(page)
    })
  }

  const dir = resolve(root, 'e2e', 'test-results')
  mkdirSync(dir, { recursive: true })
  writeFileSync(resolve(dir, 'acessibilidade.json'), JSON.stringify(findings, null, 2))
  await test.info().attach('acessibilidade.json', { body: JSON.stringify(findings, null, 2), contentType: 'application/json' })

  // Every screen was reached and analyzed; the violations are the report.
  expect(analyzed).toHaveLength(1 + visits.reduce((total, visit) => total + visit.screens.length, 0))
})
