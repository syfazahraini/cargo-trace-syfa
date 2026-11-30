<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesShipments;
use Tests\TestCase;

class MultiLanguageTest extends TestCase
{
    use MakesShipments, RefreshDatabase;

    public function test_the_app_supports_ten_languages(): void
    {
        $this->assertCount(10, config('cargotrace.locales'));
        $this->assertSame(config('cargotrace.locales'), array_keys(config('cargotrace.locale_names')));
    }

    public function test_every_language_can_be_selected_and_renders_the_login_page(): void
    {
        foreach (config('cargotrace.locales') as $code) {
            $this->from('/login')->get("/locale/{$code}")->assertRedirect('/login')->assertCookie('locale', $code);

            $this->withCookie('locale', $code)->get('/login')->assertOk()->assertSee('lang="'.$code.'"', false);
        }
    }

    public function test_arabic_is_right_to_left_and_the_others_are_not(): void
    {
        $this->withCookie('locale', 'ar')->get('/login')->assertSee('dir="rtl"', false);
        $this->withCookie('locale', 'ja')->get('/login')->assertSee('dir="ltr"', false);
    }

    public function test_every_language_file_has_the_same_keys_and_placeholders_as_indonesian(): void
    {
        $reference = json_decode(file_get_contents(lang_path('id.json')), true, flags: JSON_THROW_ON_ERROR);
        $enumKeys = array_keys(require lang_path('en/enum.php'));

        foreach (config('cargotrace.locales') as $code) {
            if ($code === 'en') {
                continue;
            }

            $file = json_decode(file_get_contents(lang_path("{$code}.json")), true, flags: JSON_THROW_ON_ERROR);
            $this->assertEmpty(array_diff(array_keys($reference), array_keys($file)), "{$code}.json misses keys");

            foreach ($reference as $key => $_) {
                preg_match_all('/:[a-z]+/', $key, $a);
                preg_match_all('/:[a-z]+/', $file[$key], $b);
                sort($a[0]);
                sort($b[0]);
                $this->assertSame($a[0], $b[0], "{$code}.json placeholder mismatch for: {$key}");
            }

            $this->assertEmpty(array_diff($enumKeys, array_keys(require lang_path("{$code}/enum.php"))), "{$code}/enum.php misses keys");
        }
    }

    public function test_every_page_renders_in_every_language(): void
    {
        $shipment = $this->makeShipment(['status' => 'IN_TRANSIT']);
        $admin = $this->admin();

        foreach (config('cargotrace.locales') as $code) {
            foreach (['/dashboard', '/shipments', "/shipments/{$shipment->id}", '/exceptions', '/notifications', '/profile', '/admin/users', '/admin/settings'] as $url) {
                $this->withCookie('locale', $code)->actingAs($admin)->get($url)->assertOk();
            }
        }
    }

    public function test_enum_labels_are_translated(): void
    {
        $this->makeShipment(['status' => 'IN_TRANSIT']);

        $this->withCookie('locale', 'ja')->actingAs($this->admin())->get('/shipments')->assertSee('輸送中');
    }
}
