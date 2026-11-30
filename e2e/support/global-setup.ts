import { execFileSync } from 'node:child_process'
import { existsSync, writeFileSync } from 'node:fs'
import { resolve } from 'node:path'
import { frontBuildDir, laravelDir, laravelEnv, phpBinary } from './environment'

/**
 * Starts every run from the same data: a fresh SQLite database with the
 * project seeders, the demo accounts among them.
 */
export default function globalSetup(): void {
  if (!existsSync(resolve(frontBuildDir, 'index.html'))) {
    throw new Error(
      'Build do front não encontrado. Gere-o no modo API, como no deploy:\n'
      + '  cd frontend && NUXT_PUBLIC_API_BASE=/api NUXT_PUBLIC_DATA_SOURCE=api npx nuxt generate',
    )
  }

  writeFileSync(laravelEnv.DB_DATABASE, '')

  execFileSync(phpBinary(), ['artisan', 'migrate:fresh', '--seed', '--force'], {
    cwd: laravelDir,
    env: { ...process.env, ...laravelEnv },
    stdio: 'inherit',
  })
}
