<?php

namespace Tests\Feature;

use App\Http\Requests\ShopCreateRequest;
use App\Models\Media;
use App\Models\Shop;
use App\Models\User;
use App\Repositories\ShopRepository;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ShopMediaUpdateTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function createTestShop(?int $logoId = null, ?int $bannerId = null): Shop
    {
        $suffix = uniqid();
        $user = User::create([
            'name' => 'Shop Owner',
            'last_name' => 'Test',
            'email' => "shop_media_{$suffix}@example.com",
            'phone' => '010' . random_int(10000000, 99999999),
            'password' => bcrypt('secret123'),
            'is_active' => true,
        ]);

        return Shop::create([
            'user_id' => $user->id,
            'name' => 'WERA Test Shop',
            'logo_id' => $logoId,
            'banner_id' => $bannerId,
            'delivery_charge' => 0,
            'address' => 'Cairo',
            'description' => 'Initial description',
            'status' => true,
            'latitude' => '30.0444',
            'longitude' => '31.2357',
        ])->refresh();
    }

    private function makeUpdateRequest(Shop $shop, array $files = [], array $overrides = []): Request
    {
        $payload = array_merge([
            'first_name' => $shop->user->name,
            'last_name' => $shop->user->last_name,
            'email' => $shop->user->email,
            'phone' => $shop->user->phone,
            'shop_name' => $shop->name,
            'address' => $shop->address,
            'description' => $shop->description,
            'delivery_charge' => 0,
            'latitude' => '30.0444',
            'longitude' => '31.2357',
        ], $overrides);

        return Request::create("/admin/shops/{$shop->id}/update", 'POST', $payload, [], $files);
    }

    public function test_1_upload_logo_when_logo_id_is_null(): void
    {
        $shop = $this->createTestShop(logoId: null, bannerId: null);
        $logo = UploadedFile::fake()->image('logo.png', 200, 200);

        $request = $this->makeUpdateRequest($shop, ['shop_logo' => $logo]);
        $updated = ShopRepository::updateByRequest($shop, $request);
        $updated->refresh();

        $this->assertNotNull($updated->logo_id);
        $this->assertNull($updated->banner_id);
        $this->assertNotNull($updated->mediaLogo);
        Storage::disk('public')->assertExists($updated->mediaLogo->src);
    }

    public function test_2_upload_banner_when_banner_id_is_null(): void
    {
        $shop = $this->createTestShop(logoId: null, bannerId: null);
        $banner = UploadedFile::fake()->image('banner.jpg', 800, 300);

        $request = $this->makeUpdateRequest($shop, ['shop_banner' => $banner]);
        $updated = ShopRepository::updateByRequest($shop, $request);
        $updated->refresh();

        $this->assertNull($updated->logo_id);
        $this->assertNotNull($updated->banner_id);
        $this->assertNotNull($updated->mediaBanner);
        Storage::disk('public')->assertExists($updated->mediaBanner->src);
    }

    public function test_3_replace_existing_logo_updates_media_without_duplicates(): void
    {
        $initialPath = Storage::disk('public')->put('shops/logo', UploadedFile::fake()->image('old_logo.png'));
        $existingMedia = Media::create([
            'type' => 'image',
            'name' => 'old_logo.png',
            'src' => $initialPath,
            'extension' => 'png',
        ]);
        $shop = $this->createTestShop(logoId: $existingMedia->id, bannerId: null);
        $mediaCountBefore = Media::count();

        $newLogo = UploadedFile::fake()->image('new_logo.png', 250, 250);
        $request = $this->makeUpdateRequest($shop, ['shop_logo' => $newLogo]);
        $updated = ShopRepository::updateByRequest($shop, $request);
        $updated->refresh();

        $this->assertSame($existingMedia->id, $updated->logo_id);
        $this->assertSame($mediaCountBefore, Media::count());
        $this->assertNotSame($initialPath, $updated->mediaLogo->src);
        Storage::disk('public')->assertMissing($initialPath);
        Storage::disk('public')->assertExists($updated->mediaLogo->src);
    }

    public function test_4_replace_existing_banner_updates_media_without_duplicates(): void
    {
        $initialPath = Storage::disk('public')->put('shops/banner', UploadedFile::fake()->image('old_banner.jpg'));
        $existingMedia = Media::create([
            'type' => 'image',
            'name' => 'old_banner.jpg',
            'src' => $initialPath,
            'extension' => 'jpg',
        ]);
        $shop = $this->createTestShop(logoId: null, bannerId: $existingMedia->id);
        $mediaCountBefore = Media::count();

        $newBanner = UploadedFile::fake()->image('new_banner.jpg', 900, 300);
        $request = $this->makeUpdateRequest($shop, ['shop_banner' => $newBanner]);
        $updated = ShopRepository::updateByRequest($shop, $request);
        $updated->refresh();

        $this->assertSame($existingMedia->id, $updated->banner_id);
        $this->assertSame($mediaCountBefore, Media::count());
        $this->assertNotSame($initialPath, $updated->mediaBanner->src);
        Storage::disk('public')->assertMissing($initialPath);
        Storage::disk('public')->assertExists($updated->mediaBanner->src);
    }

    public function test_5_update_shop_without_uploading_either_image_preserves_media(): void
    {
        $logoPath = Storage::disk('public')->put('shops/logo', UploadedFile::fake()->image('keep_logo.png'));
        $logoMedia = Media::create(['type' => 'image', 'name' => 'keep_logo.png', 'src' => $logoPath, 'extension' => 'png']);
        $shop = $this->createTestShop(logoId: $logoMedia->id, bannerId: null);

        $request = $this->makeUpdateRequest($shop, [], ['shop_name' => 'WERA Renamed Shop']);
        $updated = ShopRepository::updateByRequest($shop, $request);
        $updated->refresh();

        $this->assertSame('WERA Renamed Shop', $updated->name);
        $this->assertSame($logoMedia->id, $updated->logo_id);
        $this->assertNull($updated->banner_id);
        Storage::disk('public')->assertExists($logoPath);
    }

    public function test_6_upload_both_logo_and_banner_in_one_request(): void
    {
        $shop = $this->createTestShop(logoId: null, bannerId: null);
        $logo = UploadedFile::fake()->image('both_logo.png', 200, 200);
        $banner = UploadedFile::fake()->image('both_banner.jpg', 800, 300);

        $request = $this->makeUpdateRequest($shop, [
            'shop_logo' => $logo,
            'shop_banner' => $banner,
        ]);
        $updated = ShopRepository::updateByRequest($shop, $request);
        $updated->refresh();

        $this->assertNotNull($updated->logo_id);
        $this->assertNotNull($updated->banner_id);
        $this->assertNotSame($updated->logo_id, $updated->banner_id);
        Storage::disk('public')->assertExists($updated->mediaLogo->src);
        Storage::disk('public')->assertExists($updated->mediaBanner->src);
    }

    public function test_7_invalid_image_upload_fails_validation_not_500(): void
    {
        $invalidFile = UploadedFile::fake()->create('malware.txt', 10, 'text/plain');
        $validator = Validator::make(
            ['shop_logo' => $invalidFile, 'shop_banner' => $invalidFile],
            [
                'shop_logo' => ['nullable', 'image', 'mimes:jpg,png,jpeg,gif', 'max:2048'],
                'shop_banner' => ['nullable', 'image', 'mimes:jpg,png,jpeg,gif', 'max:2048'],
            ]
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('shop_logo', $validator->errors()->toArray());
        $this->assertArrayHasKey('shop_banner', $validator->errors()->toArray());
    }

    public function test_8_existing_media_relationships_remain_intact_across_partial_updates(): void
    {
        $logoPath = Storage::disk('public')->put('shops/logo', UploadedFile::fake()->image('l1.png'));
        $bannerPath = Storage::disk('public')->put('shops/banner', UploadedFile::fake()->image('b1.jpg'));
        $logoMedia = Media::create(['type' => 'image', 'name' => 'l1.png', 'src' => $logoPath, 'extension' => 'png']);
        $bannerMedia = Media::create(['type' => 'image', 'name' => 'b1.jpg', 'src' => $bannerPath, 'extension' => 'jpg']);
        $shop = $this->createTestShop(logoId: $logoMedia->id, bannerId: $bannerMedia->id);

        // Update only logo; banner relationship and file must stay untouched
        $request = $this->makeUpdateRequest($shop, [
            'shop_logo' => UploadedFile::fake()->image('l2.png', 200, 200),
        ]);
        $updated = ShopRepository::updateByRequest($shop, $request);
        $updated->refresh();

        $this->assertSame($logoMedia->id, $updated->logo_id);
        $this->assertSame($bannerMedia->id, $updated->banner_id);
        $this->assertSame($bannerPath, $updated->mediaBanner->src);
        Storage::disk('public')->assertExists($bannerPath);
        Storage::disk('public')->assertExists($updated->mediaLogo->src);
    }
}
