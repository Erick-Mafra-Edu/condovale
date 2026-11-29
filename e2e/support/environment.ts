import { mkdirSync } from 'node:fs'
import { dirname, resolve } from 'node:path'
import { fileURLToPath } from 'node:url'

const here = dirname(fileURLToPath(import.meta.url))

export const root = resolve(here, '..', '..')
export const laravelDir = resolve(root, 'laravel')
export const frontBuildDir = resolve(root, 'frontend', '.output', 'public')
export const dataDir = resolve(root, 'e2e', '.data')
export const port = Number(process.env.E2E_PORT ?? 8090)
export const baseURL = `http://127.0.0.1:${port}`

mkdirSync(dataDir, { recursive: true })

/**
 * Laravel configuration for the E2E server and the database reset. Variables
 * already in the environment win over laravel/.env, so the developer's own
 * database is never touched: the E2E has its own SQLite file.
 */
export const laravelEnv: Record<string, string> = {
  APP_ENV: 'local',
  APP_DEBUG: 'false',
  APP_URL: baseURL,
  APP_TIMEZONE: 'America/Sao_Paulo',
  DB_CONNECTION: 'sqlite',
  DB_DATABASE: resolve(dataDir, 'e2e.sqlite'),
  // In the E2E database, recreated on every run: the login rate limit (five
  // attempts a minute per account) lives in the cache, and a file cache
  // carried the count from one run to the next one started within a minute.
  SESSION_DRIVER: 'database',
  CACHE_STORE: 'database',
  QUEUE_CONNECTION: 'sync',
  MAIL_MAILER: 'log',
  DEPLOY_ENABLED: 'false',
}

/** Password of every demo account in database/seeders/json/users.json. */
export const demoPassword = '123456'
