import { existsSync, mkdirSync } from 'node:fs'
import { delimiter, dirname, isAbsolute, join, resolve } from 'node:path'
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
 * Absolute path of the PHP binary: PHP_BINARY when set, otherwise the first
 * absolute PATH entry that holds it. Spawning by bare name would let any
 * writable directory earlier in PATH supply its own "php".
 */
export function phpBinary(): string {
  if (process.env.PHP_BINARY && isAbsolute(process.env.PHP_BINARY)) {
    return process.env.PHP_BINARY
  }
  const names = process.platform === 'win32' ? ['php.exe'] : ['php']
  for (const dir of (process.env.PATH ?? '').split(delimiter)) {
    if (!isAbsolute(dir)) continue
    for (const name of names) {
      const candidate = join(dir, name)
      if (existsSync(candidate)) return candidate
    }
  }
  throw new Error('PHP não encontrado: instale o PHP ou defina PHP_BINARY com o caminho absoluto.')
}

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
