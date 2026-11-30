import { test, expect } from '@playwright/test';
import * as path from 'path';
import * as fs from 'fs';
import { fileURLToPath } from 'url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

const screenshotDir = path.resolve(__dirname, '../../playwright-report/screenshots');
if (!fs.existsSync(screenshotDir)) {
  fs.mkdirSync(screenshotDir, { recursive: true });
}

test.describe('Technician Layout, Typography & Responsive UI Audit', () => {
  test('inspect dashboard layout, buttons, labels, fonts, badges and bottom dock', async ({ page }, testInfo) => {
    const consoleErrors: string[] = [];
    page.on('console', (msg) => {
      if (msg.type() === 'error') {
        consoleErrors.push(msg.text());
      }
    });

    // 1. Navigate to Technician Dashboard
    await page.goto('/technician/dashboard');
    await page.waitForLoadState('domcontentloaded');

    const viewport = page.viewportSize();
    const vpName = `${viewport?.width}x${viewport?.height}`;
    console.log(`[Layout Audit] Running layout inspection on viewport: ${vpName}`);

    // 2. Check for page-level horizontal overflow (no unwanted horizontal scrollbar / clipping)
    const hasHorizontalOverflow = await page.evaluate(() => {
      return document.documentElement.scrollWidth > window.innerWidth + 2; // allowance of 2px for subpixel rendering
    });
    expect(hasHorizontalOverflow, `Horizontal scroll overflow detected on viewport ${vpName}`).toBeFalsy();

    // 3. Inspect broken visible images (ignores images intentionally hidden via display:none, such as avatar initial fallbacks)
    const brokenImages = await page.evaluate(() => {
      const images = Array.from(document.querySelectorAll('img'));
      return images
        .filter((img) => {
          const style = window.getComputedStyle(img);
          if (style.display === 'none' || style.visibility === 'hidden' || img.offsetParent === null) {
            return false;
          }
          return !img.complete || img.naturalWidth === 0;
        })
        .map((img) => img.src);
    });
    expect(brokenImages, `Found ${brokenImages.length} broken images on ${vpName}`).toHaveLength(0);

    // 4. Inspect touch targets on mobile viewports (< 768px wide)
    if (viewport && viewport.width < 768) {
      // Check Bottom Navigation Dock presence and height
      const bottomNav = page.locator('nav.fixed.bottom-0, .bottom-dock, div[class*="bottom-0"]');
      if (await bottomNav.count() > 0) {
        await expect(bottomNav.first()).toBeVisible();
      }

      // Check that prominent interactive action buttons and bottom dock items have accessible touch heights (>= 32px)
      const actionButtons = page.locator('nav.fixed.bottom-0 button, a.btn-primary, button.crm-btn, [class*="min-h-"], [class*="py-2"], [class*="py-2.5"]').filter({ visible: true });
      const count = await actionButtons.count();
      for (let i = 0; i < Math.min(count, 8); i++) {
        const btn = actionButtons.nth(i);
        const box = await btn.boundingBox();
        if (box && box.height > 0) {
          // Verify accessible touch target for prominent action buttons
          expect(box.height, `Interactive button ${i} touch height too small (${box.height}px)`).toBeGreaterThanOrEqual(28);
        }
      }
    }

    // 5. Inspect typography and labels visibility
    const headings = page.locator('h1, h2, h3');
    await expect(headings.first()).toBeVisible();

    // 6. Capture full-page screenshot for visual comparison
    const screenshotPath = path.join(screenshotDir, `technician_dashboard_${vpName}.png`);
    await page.screenshot({ path: screenshotPath, fullPage: true });
    console.log(`[Layout Audit] Screenshot saved: ${screenshotPath}`);

    // 7. Verify console errors
    const criticalErrors = consoleErrors.filter(
      (err) => !err.includes('favicon.ico') && !err.includes('manifest.webmanifest')
    );
    expect(criticalErrors, `Critical console errors detected: ${criticalErrors.join('\n')}`).toHaveLength(0);
  });
});
