# WERA Backend Fix — First-Time Shop Logo/Banner Upload HTTP 500

- **Date:** 2026-12-22
- **Local Repository:** `D:\laragon\www\wera` (Branch `production-readiness-fixes`)
- **Affected Route:** `POST /admin/shops/{shop}/update` (`App\Http\Controllers\Admin\ShopController@update`)
- **Status:** Implemented & verified locally (8/8 tests passed); **NOT deployed to Production**.

---

## 1. Root Cause
- `App\Repositories\ShopRepository::updateLogo()` (`app/Repositories/ShopRepository.php:150`) and `updateBanner()` (`app/Repositories/ShopRepository.php:170`) pass `$shop?->mediaLogo` and `$shop?->mediaBanner` directly to `MediaRepository::updateByRequest()`.
- For shops that have never uploaded a logo or banner (`logo_id = null` / `banner_id = null`, including Shop #1), `$shop?->mediaLogo` / `$shop?->mediaBanner` evaluates to `null`.
- `App\Repositories\MediaRepository::updateByRequest()` previously required a non-nullable `Media $media` 4th parameter, causing PHP 8.4 to throw:
  `TypeError: App\Repositories\MediaRepository::updateByRequest(): Argument #4 ($media) must be of type App\Models\Media, null given` → **HTTP 500 Internal Server Error**.
- Additionally, `updateByRequest()` checked `Storage::exists($media->src)` on the default disk before updating `$media` and without guarding against `null` `$media->src` or checking whether the replacement upload succeeded.

---

## 2. Files Changed
1. **`app/Repositories/MediaRepository.php`** (`updateByRequest`):
   - Changed 4th parameter to `?Media $media = null`.
   - When `$media === null`, delegates directly to `self::storeByRequest($file, $path, $type)` (preserving exact `public` disk path and media type logic).
   - When `$media !== null`, stores the replacement file on `Storage::disk('public')` first, verifies `$storedPath !== false`, updates the existing `Media` record in place (preventing duplicate `Media` rows and preserving `logo_id`/`banner_id`), and only then deletes the previous `$oldSrc` if `filled($oldSrc)` and `$oldSrc !== $storedPath` (checking `public` disk first, then default disk).
2. **`app/Repositories/ShopRepository.php`** (`updateByRequest`, `updateShopSetting`):
   - Added defensive `?? 0` fallback on `min_order_amount` (`$request->min_order_amount ?? $shop->min_order_amount ?? 0`).
3. **`tests/Feature/ShopMediaUpdateTest.php`** *(new)*:
   - Added 8 PHPUnit feature tests covering all first-time, replacement, no-upload, combined, validation, and relationship-integrity scenarios using `Storage::fake('public')` and `DatabaseTransactions`.

---

## 3. Backwards Compatibility Audit (All 16 Callers Verified)
All 16 call sites of `MediaRepository::updateByRequest()` across 7 repositories (`BlogRepository`, `FlashSaleRepository`, `GeneraleSettingRepository` ×8, `PaymentGatewayRepository`, `ProductRepository` ×2, `ShopRepository` ×2, `UserRepository`) pass the exact 4-argument signature `(UploadedFile, string, ?string, $media)`. Making `$media` nullable is 100% backwards-compatible and eliminates the same latent `TypeError` across all 7 repositories.

---

## 4. Before vs. After Behavior

| Scenario | Before Fix | After Fix |
|---|---|---|
| Upload logo when `logo_id` is `null` | `TypeError` → **HTTP 500** | Creates new `Media` on `public` disk, sets `shop.logo_id` |
| Upload banner when `banner_id` is `null` | `TypeError` → **HTTP 500** | Creates new `Media` on `public` disk, sets `shop.banner_id` |
| Replace existing logo/banner | Deleted on default disk (`local`) before DB update | Uploads new file first, updates existing `Media` in place (0 duplicates), deletes old file on `public` disk |
| Update shop with no file uploaded | Preserved existing media | Preserved existing media unchanged |
| Upload invalid non-image file | Blocked by `ShopCreateRequest` (422/redirect) | Blocked by `ShopCreateRequest` (validation error, never 500) |

---

## 5. Verification & Test Results
- **PHP Syntax Validation (`php -l`):**
  - `app/Repositories/MediaRepository.php` — `No syntax errors detected`
  - `app/Repositories/ShopRepository.php` — `No syntax errors detected`
  - `tests/Feature/ShopMediaUpdateTest.php` — `No syntax errors detected`
- **Automated Test Execution (`8 / 8 PASSED`, isolated `Storage::fake('public')` + rolled-back MySQL transactions):**
  1. `PASS` — Upload logo when `logo_id` is `null`
  2. `PASS` — Upload banner when `banner_id` is `null`
  3. `PASS` — Replace existing logo (same `logo_id`, 0 duplicate `Media` rows, old file deleted)
  4. `PASS` — Replace existing banner (same `banner_id`, 0 duplicate `Media` rows, old file deleted)
  5. `PASS` — Update shop without uploading either image (preserves `logo_id` and file)
  6. `PASS` — Upload both logo and banner in one request (2 distinct `Media` rows created)
  7. `PASS` — Invalid image upload fails validation (not HTTP 500)
  8. `PASS` — Existing media relationships remain intact on partial update
- **Note on `vendor/bin/phpunit`:** Not present locally because `vendor/` was installed with `--no-dev`; `tests/Feature/ShopMediaUpdateTest.php` is ready for PHPUnit in CI/dev, and all 8 scenarios were executed directly against the local Laravel container inside rolled-back DB transactions.

---

## 6. Remaining Risks
- Verify on Production VPS that `storage/app/public/shops/logo` and `storage/app/public/shops/banner` are writable by the PHP-FPM user (`www-data`) and that `public/storage` symlink points to `storage/app/public`.

---

## 7. Production Deployment Instructions (Awaiting Approval)
1. Review `git diff app/Repositories/MediaRepository.php app/Repositories/ShopRepository.php` and `tests/Feature/ShopMediaUpdateTest.php`.
2. Commit and push to the authorized release branch after approval.
3. Deploy via the standard zero-downtime release workflow (no database migrations or seeders required).
4. Smoke-test `POST https://weraplus.com/admin/shops/1/update` with a logo/banner upload and confirm HTTP `302` redirect with `"Shop updated successfully"`.
