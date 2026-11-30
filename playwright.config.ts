import { defineConfig, devices } from '@playwright/test';
import * as path from 'path';
import { fileURLToPath } from 'url';
import * as dotenv from 'dotenv';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

// Load environment variables from .env
dotenv.config();

// Ensure dedicated DEV/E2E database is used, never production
if (process.env.APP_ENV === 'production') {
  throw new Error('SAFETY BLOCK: Playwright E2E suite refused to execute in production (APP_ENV=production).');
}

const authFile = path.resolve(__dirname, 'playwright/.auth/tech.json');
const baseURL = process.env.E2E_BASE_URL || 'http://technician.localhost:8002';

export default defineConfig({
  testDir: './playwright',
  testMatch: /tests\/.*\.spec\.ts/,
  fullyParallel: false,
  forbidOnly: !!process.env.CI,
  retries: process.env.CI ? 2 : 0,
  workers: 1, // Single worker avoids database record collisions between tests
  reporter: [
    ['html', { open: 'never' }],
    ['list']
  ],
  use: {
    baseURL,
    trace: 'on-first-retry',
    screenshot: 'only-on-failure',
    video: 'retain-on-failure',
  },

  projects: [
    // 1. Setup project — authenticates existing technician and saves storageState
    {
      name: 'setup',
      testMatch: /auth\.setup\.ts/,
    },

    // 2. Technician Mobile Phone 360 (Primary E2E Project required by spec)
    {
      name: 'tech-phone-360',
      dependencies: ['setup'],
      use: {
        storageState: authFile,
        viewport: { width: 360, height: 800 },
        isMobile: true,
        hasTouch: true,
        userAgent: 'Mozilla/5.0 (Linux; Android 14; Mobile) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Mobile Safari/537.36',
      },
    },

    // 3. Compact Mobile (375 × 812 — iPhone Mini / Small Android touch & dock test)
    {
      name: 'tech-mobile-375',
      dependencies: ['setup'],
      use: {
        storageState: authFile,
        viewport: { width: 375, height: 812 },
        isMobile: true,
        hasTouch: true,
      },
    },

    // 4. Standard Mobile (390 × 844 — iPhone 13/14/15 standard)
    {
      name: 'tech-mobile-390',
      dependencies: ['setup'],
      use: {
        storageState: authFile,
        viewport: { width: 390, height: 844 },
        isMobile: true,
        hasTouch: true,
      },
    },

    // 5. Tablet Portrait (768 × 1024 — iPad vertical view)
    {
      name: 'tech-tablet-768',
      dependencies: ['setup'],
      use: {
        storageState: authFile,
        viewport: { width: 768, height: 1024 },
        hasTouch: true,
      },
    },

    // 6. Tablet Landscape (1024 × 768 — iPad horizontal view)
    {
      name: 'tech-tablet-1024',
      dependencies: ['setup'],
      use: {
        storageState: authFile,
        viewport: { width: 1024, height: 768 },
      },
    },

    // 7. Desktop Laptop (1440 × 900 — Standard Workstation display)
    {
      name: 'tech-desktop-1440',
      dependencies: ['setup'],
      use: {
        storageState: authFile,
        viewport: { width: 1440, height: 900 },
      },
    },

    // 8. Desktop Widescreen (1920 × 1080 — Full HD Monitor display)
    {
      name: 'tech-desktop-1920',
      dependencies: ['setup'],
      use: {
        storageState: authFile,
        viewport: { width: 1920, height: 1080 },
      },
    },
  ],

  // Requirement 8: WebServer running explicitly on port 8002
  // Binds cleanly to port 8002 as the dedicated technician server
  webServer: {
    command: 'php artisan serve --host=127.0.0.1 --port=8002',
    url: 'http://127.0.0.1:8002',
    reuseExistingServer: true,
    timeout: 60 * 1000,
    stdout: 'ignore',
    stderr: 'pipe',
    env: {
      LOGIN_PORTAL: 'technician',
    },
  },
});
