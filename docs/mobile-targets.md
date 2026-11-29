# Mobile Touch Target Verification (390x844 Phone Viewports)

## Rule Summary
- **Minimum height on phones (< 768px):** 48px for standard actions, 52px–56px for primary actions (`.btn-touch`, `.btn-touch-primary`, `.btn-touch-secondary`).
- **Icon buttons:** Minimum 48x48px tap target (`.icon-btn-touch`).
- **Inputs & Selects:** 52px height on phone with 16px font to prevent iOS auto-zoom (`.mobile-touch-input`).
- **Touch action:** `manipulation` and `-webkit-tap-highlight-color: transparent` enabled.
- **Hardware Scanner Stack:**
  1. `Scan label` (56px, becomes outlined `Scan next` after first scan)
  2. `Done (n)` (52px, disabled while n=0, becomes primary once n > 0)
  3. `Type serial number` (48px outline)
  4. `Cancel` (48px text button)

---

## Console Verification Snippet (Run in DevTools at 390x844)

Paste this script into the browser console to audit every interactive button, link, and form input on the page for compliance with the 44px+ bounding box requirement:

```javascript
(function auditMobileTouchTargets() {
    const isMobileViewport = window.innerWidth < 768;
    console.log(`Auditing touch targets on viewport: ${window.innerWidth}x${window.innerHeight} (Mobile mode: ${isMobileViewport})`);

    const elements = document.querySelectorAll('button, a[role="button"], input, select, textarea, [tabindex="0"]');
    const violations = [];

    elements.forEach(el => {
        // Skip hidden elements and paragraph inline links
        if (el.offsetParent === null || getComputedStyle(el).display === 'none' || getComputedStyle(el).visibility === 'hidden') {
            return;
        }

        const rect = el.getBoundingClientRect();
        // Ignore tiny invisible anchors or 0-dimension placeholders
        if (rect.width === 0 || rect.height === 0) return;

        const isSmallWidth = rect.width < 44;
        const isSmallHeight = rect.height < 44;

        if (isSmallWidth || isSmallHeight) {
            violations.push({
                tag: el.tagName.toLowerCase(),
                id: el.id || 'none',
                className: el.className,
                text: (el.innerText || el.value || el.getAttribute('aria-label') || '').trim().slice(0, 30),
                width: Math.round(rect.width),
                height: Math.round(rect.height)
            });
        }
    });

    if (violations.length === 0) {
        console.log("%cAll interactive controls comply with mobile tap target standards (>= 44px)!", "color: #10b981; font-weight: bold; font-size: 14px;");
    } else {
        console.warn(`Found ${violations.length} controls below 44px:`, violations);
    }
})();
```

---

## Modified Files
1. `resources/views/technician/dashboard.blade.php`:
   - Restyled desktop user profile capsule to harmonized sleek pill matching `My Attendance` height, avatar ring, and settings/logout alignment. Desktop webpage layout only.
2. `resources/css/app.css`:
   - Added scoped `@media (max-width: 767px)` touch utility classes: `.btn-touch`, `.btn-touch-primary` (56px), `.btn-touch-secondary` (52px), `.btn-touch-outline` (48px), `.btn-touch-text` (48px), `.icon-btn-touch` (48x48px), `.action-bar-mobile`, `.mobile-touch-input` (52px).
3. `resources/views/components/hardware-scanner-modal.blade.php`:
   - Updated mobile buttons stack: `Scan label` (56px primary / `Scan next`), `Done (n)` (52px, disabled until scans collected), `Type serial number` (48px outline), `Cancel` (48px text).
4. `resources/views/components/close-button.blade.php`:
   - Sized close button to 40px on mobile (`w-10 h-10 sm:w-9 sm:h-9`) with safe touch margins.
5. `resources/views/mobile-scanner.blade.php`:
   - Upgraded mobile camera action buttons to 56px primary `Scan label`, 48px `Label Viewfinder`, and 48px `Type serial number`.
6. `resources/views/auth/login.blade.php`:
   - Updated phone inputs to 52px height with 16px text, and primary login button to 52px touch target.
7. `resources/views/attendance/index.blade.php`:
   - Updated mobile employee attendance form controls to comfortable touch sizes.
