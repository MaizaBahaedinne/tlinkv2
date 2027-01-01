<?php

namespace Tests\Feature;

use App\Models\AppModule;
use App\Models\User;
use App\Support\Store\StoreSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\GrantsAccess;
use Tests\TestCase;

/** L'administration ouvre ou ferme chaque module aux membres : menus et pages suivent, l'administration reste accessible. */
class ModuleOpeningTest extends TestCase
{
    use GrantsAccess;
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create();
        $this->grantPlatformAdmin($admin);

        return $admin;
    }

    private function switchTo(string $module, bool $open): void
    {
        $this->actingAs($this->admin())->put(route('admin.openings.update', $module), ['open' => $open ? 1 : 0])
            ->assertRedirect(route('admin.openings.index').'#module-'.$module);
    }

    /** @return array<string, array{string, string}> */
    public static function memberPages(): array
    {
        return [
            'agenda' => ['agenda', '/agenda'],
            'activités' => ['challenges', '/defis'],
            'mon bureau' => ['office', '/mon-bureau'],
            'mentorat' => ['mentoring', '/mentorat'],
            'messenger' => ['messenger', '/messagerie'],
            'academy' => ['academy', '/academy'],
            'boutique' => ['store', '/boutique'],
            'webmail' => ['webmail', '/webmail'],
            'carte' => ['card', '/ma-carte'],
        ];
    }

    #[DataProvider('memberPages')]
    public function test_a_closed_module_disappears_from_the_menus_and_its_page(string $module, string $path): void
    {
        $member = User::factory()->create();
        $this->switchTo($module, false);

        $this->actingAs($member)->get($path)->assertNotFound()->assertSee('pas ouvert pour le moment');
        $this->actingAs($member)->getJson($path)->assertNotFound();
        $this->actingAs($member)->get('/notifications')->assertOk()->assertDontSee('href="'.url($path).'"', false)->assertDontSee('href="'.$path.'"', false);

        $this->switchTo($module, true);

        $this->assertStringNotContainsString('pas ouvert pour le moment', (string) $this->actingAs($member)->get($path)->getContent());
    }

    public function test_the_page_shows_the_state_of_each_module_and_is_for_global_admins(): void
    {
        $this->switchTo('academy', false);

        $html = (string) $this->get(route('admin.openings.index'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/aria-checked="false" aria-labelledby="module-academy-name"/', $html);
        $this->assertMatchesRegularExpression('/aria-checked="true" aria-labelledby="module-agenda-name"/', $html);

        $member = User::factory()->create();
        $this->actingAs($member)->get(route('admin.openings.index'))->assertForbidden();
        $this->actingAs($member)->put(route('admin.openings.update', 'academy'), ['open' => 1])->assertForbidden();
        $this->actingAs($this->admin())->put(route('admin.openings.update', 'inconnu'), ['open' => 1])->assertNotFound();
    }

    public function test_opening_a_module_switched_off_in_the_technical_catalogue_reactivates_it(): void
    {
        AppModule::query()->whereIn('key', ['mentoring', 'mentoring.tickets'])->update(['is_active' => false]);

        $this->switchTo('mentoring', true);

        $this->assertSame(0, AppModule::query()->whereIn('key', ['mentoring', 'mentoring.tickets'])->where('is_active', false)->count());
        $this->actingAs(User::factory()->create())->get('/mentorat')->assertOk();
    }

    public function test_the_store_switch_is_the_store_setting(): void
    {
        $this->switchTo('store', true);
        $this->assertTrue(StoreSettings::get('enabled'));

        $this->switchTo('store', false);
        $this->assertFalse(StoreSettings::get('enabled'));
    }

    public function test_admin_pages_stay_open_while_the_module_is_closed(): void
    {
        $this->switchTo('mentoring', false);

        $this->get(route('admin.mentoring.mentors.index'))->assertOk();
    }
}
