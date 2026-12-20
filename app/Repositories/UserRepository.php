<?php

namespace App\Repositories;

use Carbon\Carbon;
use App\Enums\Roles;
use App\Models\User;
use App\Models\Media;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Models\DriverLocation;
use App\Support\PhoneNumber;
use App\Support\DefaultPhoneCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class UserRepository extends Repository
{
    /**
     * Get the model.
     *
     * @return string The model class.
     */
    public static function model()
    {
        return User::class;
    }

    /**
     * Find a record by phone number.
     *
     * @param  datatype  $phone  description
     * @return Some_Return_Value
     */
    public static function findByPhone($phone)
    {
        return self::query()->where('phone', $phone)->orWhere('email', $phone)->first();
    }

    /**
     * Find an account by email, or by phone number and country code. Both
     * the typed number and the code are normalized, so "01835924457",
     * "+8801835924457" and "1835924457" with code 880 find the same account.
     * Without a code (older apps) any country matches. When staff share the
     * number, the account with the $prefer relation (customer, shop) wins.
     */
    public static function findByPhoneOrEmail(?string $contact, ?string $phoneCode = null, string $prefer = 'customer'): ?User
    {
        if (blank($contact)) {
            return null;
        }

        if (PhoneNumber::isEmail($contact)) {
            return self::query()->where('email', trim($contact))->first();
        }

        [$code, $national] = PhoneNumber::normalize($phoneCode, $contact);
        $candidates = self::queryByPhone($contact, $phoneCode)?->with($prefer)->get();

        // the normalized row first, then the preferred role over staff sharing the number
        return $candidates?->sortByDesc(fn (User $user) => [
            $user->phone === $national && $user->phone_code === $code,
            $user->{$prefer} !== null,
        ])->first();
    }

    /** True when another account already has this number, however it was saved. */
    public static function phoneTaken(?string $phone, ?string $phoneCode = null, ?int $ignoreId = null): bool
    {
        return (bool) self::queryByPhone($phone, $phoneCode)
            ?->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    /**
     * The guest checkout account under this number or email, if any. Only a
     * guest may be taken over by registering; every other account is "taken".
     */
    public static function findGuest(?string $phone, ?string $phoneCode, ?string $email): ?User
    {
        $candidates = collect(self::queryByPhone($phone, $phoneCode)?->get())
            ->merge(filled($email) ? self::query()->where('email', $email)->get() : []);

        return $candidates->first(fn (User $user) => self::isGuest($user));
    }

    /** Guest checkout saves a customer without a password (see AddressRepository::storeByGuestUser). */
    public static function isGuest(User $user): bool
    {
        return $user->getRoleNames()->all() === [Roles::CUSTOMER->value]
            && Hash::check('', (string) $user->password);
    }

    /** Accounts saved under any form of this number, or null when it has no digits. */
    private static function queryByPhone(?string $phone, ?string $phoneCode)
    {
        $hasCode = DefaultPhoneCode::digits($phoneCode) !== null;
        [$code, $national] = PhoneNumber::normalize($phoneCode, $phone);
        if ($national === '') {
            return null;
        }

        return self::query()
            ->whereIn('phone', PhoneNumber::storedForms($national, $phone))
            ->when($hasCode, fn ($query) => $query->where(function ($query) use ($code) {
                // rows saved before codes were stored have none
                $query->where('phone_code', $code)->orWhereNull('phone_code')->orWhere('phone_code', '');
            }));
    }

    public static function findByContact($contact)
    {
        return self::query()->where('phone', $contact)
            ->orWhere('email', $contact)
            ->first();
    }

    /**
     * Check if a user with the given social auth provider and email exists in the database.
     * If the user does not exist, create a new user.
     *
     * @param  Request  $request  The request object
     * @param  string  $provider  The social auth provider
     * @return User The found or created user
     */
    public static function socialAuthCheckOrCreate($request, $provider)
    {
        if (! $request['email'] && ! $request['phone']) {
            $user = self::query()->where('auth_type', $provider)->where('auth_id', $request['id'])->first();
            if ($user) {
                return $user;
            }
        }

        $user = self::query()->where('auth_type', $provider)
            ->where('email', $request['email'])
            ->when(! empty($request['phone']), function ($query) use ($request) {
                $query->orWhere('phone', $request['phone']);
            })->first();

        if ($user) {
            return $user;
        }

        $profileUrl = $request['profile_url'];
        $media = null;

        if ($profileUrl) {
            $filename = 'users/' . Str::random(10) . '.jpg';

            $imageContent = Http::get($profileUrl)->body();
            Storage::disk('public')->put($filename, $imageContent);

            $media = Media::create([
                'type' => 'image',
                'name' => $filename,
                'src' => $filename,
                'extension' => 'jpg',
            ]);
        }

        $user = self::create([
            'name' => $request['name'],
            'email' => $request['email'],
            'phone' => $request['phone'],
            'auth_type' => $provider,
            'auth_id' => $request['id'],
            'gender' => $request['gender'],
            'is_active' => true,
            'password' => Hash::make('password'),
            'media_id' => $media ? $media->id : null,
        ]);

        // Create a new customer
        CustomerRepository::storeByRequest($user);

        // create wallet
        WalletRepository::storeByRequest($user);

        $user->assignRole(Roles::CUSTOMER->value);

        \App\Services\WhatsAppNotifier::accountCreated($user);

        return $user;
    }

    /**
     * Register a new user.
     *
     * @param  Request  $request  The request object
     */
    public static function registerNewUser(Request $request): User
    {
        $thumbnail = null;
        if ($request->hasFile('profile_photo')) {
            $thumbnail = MediaRepository::storeByRequest(
                $request->profile_photo,
                'users/profile',
            );
        }

        return self::create([
            'name' => $request->first_name ?? $request->name,
            'last_name' => $request->last_name,
            'phone' => $request->phone,
            'email' => $request->email,
            'password' => Hash::make($request->password ?? ''),
            'media_id' => $thumbnail ? $thumbnail->id : null,
            'gender' => $request->gender,
            'date_of_birth' => $request->date_of_birth ?? null,
            'country' => $request->country,
            'phone_code' => $request->phone_code ?: \App\Support\DefaultPhoneCode::get(),
            'is_active' => true,
        ]);
    }

    public static function storeByRequest($request): User
    {
        $thumbnail = null;
        if ($request->hasFile('profile_photo')) {
            $thumbnail = MediaRepository::storeByRequest(
                $request->profile_photo,
                'users/profile',
                'image'
            );
        }

        return self::create([
            'name' => $request->first_name ?? $request->name,
            'last_name' => $request->last_name,
            'email' => $request->email,
            'phone' => $request->phone,
            'gender' => $request->gender,
            'password' => Hash::make($request->password ?? $request->phone),
            'media_id' => $thumbnail ? $thumbnail->id : null,
            'driving_lience' => $request->driving_lience,
            'date_of_birth' => $request->date_of_birth,
            'vehicle_type' => $request->vehicle_type,
            'country' => $request->country,
            'phone_code' => $request->phone_code ?: \App\Support\DefaultPhoneCode::get(),
            'is_active' => $request->is_active ? true : false,
            'shop_id' => $request->shop_id ?? null,
        ]);
    }

    /**
     * Get the access token for the user.
     *
     * @param  User  $user  The user for whom the token is being obtained
     * @return array
     */
    public static function getAccessToken(User $user)
    {
        // $token = $user->createToken('user token');
        $token = $user->createToken('api_token')->plainTextToken;

        return [
            'auth_type' => 'Bearer',
            'token' => $token,
            'expires_at' => now()->addDays(30)->toDateTimeString(),
        ];
    }

    /**
     * Update user by request.
     *
     * @param  $request  The user request
     * @param  mixed  $user  The user
     */
    public static function updateByRequest($request, $user): User
    {
        $thumbnail = self::updateProfilePhoto($request, $user);
        $name = $request->name ?? $request->first_name;
        $user->update([
            'name' => $name,
            'last_name' => $request->last_name,
            'email' => $request->email,
            'phone' => $request->phone,
            'media_id' => $thumbnail ? $thumbnail->id : null,
            'gender' => $request->gender,
            'date_of_birth' => $request->date_of_birth ? Carbon::parse($request->date_of_birth)->format('Y-m-d') : $user->date_of_birth,
            'driving_lience' => $request->driving_lience,
            'vehicle_type' => $request->vehicle_type,
            'country' => $request->country ?? $user->country,
            'phone_code' => $request->phone_code ?? $user->phone_code,
        ]);

        return $user;
    }

    /**
     * Update the user's profile photo.
     */
    private static function updateProfilePhoto($request, $user)
    {
        $thumbnail = $user->media;
        if ($request->hasFile('profile_photo') && $thumbnail == null) {
            $thumbnail = MediaRepository::storeByRequest(
                $request->profile_photo,
                'users/profile',
            );
        }

        if ($request->hasFile('profile_photo') && $thumbnail) {
            $thumbnail = MediaRepository::updateByRequest(
                $request->profile_photo,
                'users/profile',
                'image',
                $thumbnail
            );
        }

        return $thumbnail;
    }

    public static function registerGuestUser(Request $request, User $user)
    {
        $user->update([
            'name' => $request->first_name ?? $request->name,
            'last_name' => $request->last_name,
            'phone' => $request->phone,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'gender' => $request->gender,
            'date_of_birth' => $request->date_of_birth ?? null,
            'country' => $request->country,
            'phone_code' => $request->phone_code ?: \App\Support\DefaultPhoneCode::get(),
            'is_active' => true,
        ]);
        return $user;
    }

    public static function locationByRequest($request, $user): User
    {
        $location = DriverLocation::updateOrCreate(
            [
                'driver_id' => $user->driver->id,
            ],
            [
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
            ]
        );

        // A rider standing still sends the same point: Eloquent skips the save, so mark it fresh
        // anyway, or auto-assign treats a waiting rider's location as stale.
        if (! $location->wasRecentlyCreated && ! $location->wasChanged()) {
            $location->touch();
        }

        return $user;
    }
}
