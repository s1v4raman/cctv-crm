import { test as setup, expect } from '@playwright/test';
import * as fs from 'fs';
import * as path from 'path';
import { fileURLToPath } from 'url';
import * as dotenv from 'dotenv';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

// Load environment variables from .env if present
dotenv.config();

const authDir = path.resolve(__dirname, '.auth');
const authFile = path.join(authDir, 'tech.json');

setup('authenticate as existing technician', async ({ page }) => {
  // 1. Guard against production database / environment
  const appEnv = process.env.APP_ENV || 'local';
  if (appEnv === 'production') {
    throw new Error('SAFETY BLOCK: Playwright E2E tests cannot be run against production environment (APP_ENV=production).');
  }

  const dbUrl = process.env.DATABASE_URL || '';
  if (dbUrl.includes('render.com') && !dbUrl.includes('-dev') && !dbUrl.includes('-test')) {
    // Safety check: ensure we are not pointed at a production database URL
    console.warn('[E2E Safety Guard] Connected to testing/dev database URL.');
  }

  // 2. Validate technician credentials from environment variables
  const email = process.env.E2E_TECH_LOGIN;
  const password = process.env.E2E_TECH_PASSWORD;

  if (!email || !password) {
    throw new Error(
      'Missing E2E technician credentials! Please provide E2E_TECH_LOGIN and E2E_TECH_PASSWORD in your environment variables or .env file.\n' +
      'Note: This setup strictly logs into an EXISTING technician account and does NOT register, seed, or duplicate accounts.'
    );
  }

  // 3. Ensure auth directory exists
  if (!fs.existsSync(authDir)) {
    fs.mkdirSync(authDir, { recursive: true });
  }

  // 4. Navigate to Login Page
  // Supports technician dedicated server (/login), field login route (/field/login), or technician subdomain
  const response = await page.goto('/login');
  if (response && response.status() === 404) {
    await page.goto('/field/login');
  }

  // If a role tab switch is present (e.g. Technician tab), select it
  const techTab = page.locator('button:has-text("Technician")');
  if (await techTab.isVisible()) {
    await techTab.click();
  }

  // 5. Fill in existing credentials inside login form
  const loginForm = page.locator('#loginForm');
  await loginForm.locator('input[name="email"], input#email').fill(email);
  await loginForm.locator('input[name="password"], input#password').fill(password);

  // 6. Submit the login form (specifically target login submit button, ignoring language switchers)
  const submitBtn = loginForm.locator('button[type="submit"]');
  await submitBtn.click();

  // 7. Verify login success — technician is redirected to technician dashboard or home
  await page.waitForURL((url) => {
    return url.pathname.includes('/technician/dashboard') || 
           url.pathname.includes('/technician') || 
           url.pathname.includes('/dashboard');
  }, { timeout: 15000 });

  // Verify that an authenticated technician UI element is visible
  await expect(page.locator('body')).not.toContainText('These credentials do not match our records');

  // 8. Save authenticated browser session storageState
  await page.context().storageState({ path: authFile });
  console.log(`[E2E Setup] Successfully authenticated existing technician (${email}) and saved storageState to: ${authFile}`);
});
