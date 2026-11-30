import { defineConfig } from '@playwright/test'
import { baseURL, frontBuildDir, laravelEnv, phpBinary, port } from './support/environment'

export default defineConfig({
  testDir: './tests',
  // One PHP server and one database shared by every flow: run them in order.
  fullyParallel: false,
  workers: 1,
  timeout: 120_000,
  expect: { timeout: 15_000 },
  outputDir: './test-results',
  reporter: [
    ['list'],
    ['html', { outputFolder: './playwright-report', open: 'never' }],
    ['json', { outputFile: './test-results/results.json' }],
  ],
  globalSetup: './support/global-setup.ts',
  use: {
    baseURL,
    // On Windows the Edge that ships with the system; elsewhere the Chromium
    // installed by "npx playwright install chromium".
    channel: process.env.E2E_CHANNEL ?? (process.platform === 'win32' ? 'msedge' : undefined),
    // E2E_SLOWMO=400 waits 400 ms before each action, so a recording or a
    // live run can be followed by eye; unset, the suite runs at full speed.
    launchOptions: { slowMo: Number(process.env.E2E_SLOWMO ?? 0) },
    locale: 'pt-BR',
    timezoneId: 'America/Sao_Paulo',
    viewport: { width: 1366, height: 820 },
    video: 'on',
    screenshot: 'on',
    trace: 'retain-on-failure',
  },
  webServer: {
    command: `"${phpBinary()}" -S 127.0.0.1:${port} -t "${frontBuildDir}" router.php`,
    url: `${baseURL}/up`,
    env: { ...process.env, ...laravelEnv } as Record<string, string>,
    reuseExistingServer: false,
    timeout: 60_000,
    // The built-in server logs every request on stderr, and a crash only
    // there: kept in CI, where nobody watches the terminal; silent locally.
    stdout: 'ignore',
    stderr: process.env.CI ? 'pipe' : 'ignore',
  },
})
