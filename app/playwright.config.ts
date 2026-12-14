import { defineConfig, devices } from '@playwright/test'

/**
 * The whole app as a person uses it: the production build behind the headers of production, with the real
 * API and MySQL. It runs in the CI; every person, bank and amount in it is made up.
 */
const APP = 'http://localhost:4173'
const API = 'http://127.0.0.1:8000'

export default defineConfig({
  testDir: './e2e',
  testMatch: '*.flow.ts',
  workers: 1, // they share one server and one database
  forbidOnly: true,
  timeout: 120_000,
  expect: { timeout: 10_000 },
  reporter: [['list'], ['github'], ['html', { open: 'never' }]],
  use: { baseURL: APP, locale: 'es-MX', timezoneId: 'America/Tijuana', trace: 'retain-on-failure' },
  projects: [
    { name: 'phone', use: { ...devices['Pixel 7'] }, testIgnore: 'layout.flow.ts' },
    // Playwright can only cut the network of the worker that opens the app offline in Chromium.
    { name: 'iphone', use: { ...devices['iPhone 15'] }, testIgnore: ['layout.flow.ts', 'offline.flow.ts'] },
    { name: 'pc', use: { ...devices['Desktop Chrome'], viewport: { width: 1440, height: 900 } } },
  ],
  webServer: [
    {
      command: 'php -S 127.0.0.1:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php',
      cwd: '../api/public',
      url: `${API}/up`,
    },
    { command: 'node e2e/server.ts', url: APP },
  ],
})
