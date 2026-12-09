<?php

namespace App\Providers;

use App\Enums\AssetOwnerType;
use App\Models\AiScan;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Location;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();
        $this->configureMorphMap();
    }

    /**
     * Configure the names stored in polymorphic *_type columns.
     *
     * Tanpa morph map, Laravel menyimpan nama class lengkap (misalnya "App\Models\Asset")
     * di kolom assets.owner_type, media.mediable_type, dan taggables.taggable_type.
     * Dengan morph map, yang disimpan adalah nama pendek di bawah ini, dan Laravel tahu
     * nama pendek itu menunjuk ke model (tabel) mana.
     *
     * enforceMorphMap membuat Laravel menolak menyimpan model yang belum terdaftar di sini,
     * supaya tidak ada nama class yang bocor ke database.
     *
     * Catatan: User didaftarkan dengan nama "personal" karena itu nilai assets.owner_type
     * untuk aset pribadi. Akibatnya kolom morph lain yang menunjuk ke user (misalnya
     * personal_access_tokens.tokenable_type milik Sanctum) juga berisi "personal".
     */
    private function configureMorphMap(): void
    {
        Relation::enforceMorphMap([
            // Pemilik aset (assets.owner_type)
            AssetOwnerType::Personal->value => AssetOwnerType::Personal->modelClass(),
            AssetOwnerType::Workspace->value => AssetOwnerType::Workspace->modelClass(),
            AssetOwnerType::Group->value => AssetOwnerType::Group->modelClass(),
            // Pemilik media (media.mediable_type) dan target tag (taggables.taggable_type)
            'asset' => Asset::class,
            'ai_scan' => AiScan::class,
            'location' => Location::class,
            'category' => Category::class,
        ]);
    }

    /**
     * Configure the rate limiters for the authentication endpoints.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('email-login-code', fn (Request $request) => [
            Limit::perMinute(3)->by('email:'.Str::lower($request->string('email'))),
            Limit::perMinute(10)->by('ip:'.$request->ip()),
        ]);

        RateLimiter::for('email-login-verify', fn (Request $request) => Limit::perMinute(10)->by(
            Str::lower($request->string('email')).'|'.$request->ip()
        ));
    }
}
