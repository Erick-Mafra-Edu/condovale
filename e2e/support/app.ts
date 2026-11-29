import { expect, type Page } from '@playwright/test'
import { demoPassword } from './environment'

/**
 * Demo accounts from database/seeders/json/users.json. The login allows five
 * attempts a minute per account, and the whole suite runs in about thirty
 * seconds: spread the logins across accounts instead of reusing one.
 */
export const accounts = {
  resident: 'resident@gmail.com',
  resident2: 'resident2@gmail.com',
  syndic: 'syndic@gmail.com',
  employee: 'employee@gmail.com',
  admin: 'admin@gmail.com',
} as const

export async function login(page: Page, email: string): Promise<void> {
  await page.goto('/')
  await page.getByLabel('E-mail').fill(email)
  await page.getByLabel('Senha').fill(demoPassword)
  await page.getByRole('button', { name: 'Entrar no CondoVale' }).click()
  await expect(page.getByRole('button', { name: 'Sair' })).toBeVisible()
}

export async function logout(page: Page): Promise<void> {
  await page.getByRole('button', { name: 'Sair' }).click()
  await expect(page.getByRole('button', { name: 'Entrar no CondoVale' })).toBeVisible()
}

/** Opens a module from the side navigation. */
export async function openModule(page: Page, label: string): Promise<void> {
  await page.locator('nav').getByRole('button', { name: label, exact: true }).first().click()
}

/** yyyy-mm-dd of the local calendar day, the format of the calendar cells. */
export function isoDate(date: Date): string {
  const pad = (value: number) => String(value).padStart(2, '0')
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`
}

/** A unique suffix, so a rerun against the same database never collides. */
export const runId = Date.now().toString(36).slice(-5).toUpperCase()
