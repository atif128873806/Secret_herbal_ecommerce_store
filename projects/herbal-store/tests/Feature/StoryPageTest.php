<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\IngredientSeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoryPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ProductSeeder::class, IngredientSeeder::class]);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_admin' => true])->save();

        return $user;
    }

    public function test_story_page_shows_the_four_chapters_in_order(): void
    {
        $this->get('/our-story')->assertOk()
            ->assertSeeInOrder(['Care that fits an ordinary day', 'Start with four steps', 'Say what things are', 'Help you choose', 'not a medical diagnosis', 'Bring it to your door', 'Find where to begin'])
            ->assertSee(route('home').'#ingredients')
            ->assertSee(route('quiz.show'));
    }

    public function test_story_page_is_linked_from_the_home_page_and_sitemap(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertSee('href="'.route('pages.story').'"', false)
            ->assertSee('id="ingredients"', false)
            ->assertDontSee('#brand-story');

        $this->get('/sitemap.xml')->assertOk()->assertSee(route('pages.story'));
    }

    public function test_ingredients_link_is_left_out_when_the_home_page_has_none(): void
    {
        Ingredient::query()->update(['is_active' => false]);

        $this->get(route('pages.story'))->assertOk()
            ->assertSee('Say what things are')
            ->assertDontSee('#ingredients');
    }

    public function test_blank_letter_is_labelled_as_a_sample_and_hidden_for_real_products(): void
    {
        $this->get(route('pages.story'))->assertOk()
            ->assertSee('A letter from Shazia')
            ->assertSee('Demo preview: the real letter will replace this text before launch.');

        Product::query()->update(['is_demo' => false]);

        $this->get(route('pages.story'))->assertOk()->assertDontSee('A letter from Shazia');
    }

    public function test_admin_can_write_and_clear_the_letter(): void
    {
        $admin = $this->admin();
        Product::query()->update(['is_demo' => false]);

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'delivery_fee' => 200,
            'story_note' => "  First <b>part</b>.\r\nSame paragraph.\r\n\r\nSecond part.  ",
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.settings.edit'));

        $this->get(route('admin.settings.edit'))->assertOk()->assertSee('Second part.');
        $page = $this->get(route('pages.story'))->assertOk()
            ->assertSee('First &lt;b&gt;part&lt;/b&gt;.', false)
            ->assertSee('<p>Second part.</p>', false)
            ->assertDontSee('Demo preview: the real letter');
        $this->assertStringNotContainsString('<b>part</b>', $page->getContent());

        // A form without the field leaves the letter alone; an empty field removes it.
        $this->put(route('admin.settings.update'), ['delivery_fee' => 200]);
        $this->assertStringContainsString('Second part.', (string) Setting::get('story_note'));
        $this->put(route('admin.settings.update'), ['delivery_fee' => 200, 'story_note' => '']);
        $this->get(route('pages.story'))->assertOk()->assertDontSee('A letter from Shazia');
    }

    public function test_letter_length_is_limited(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.settings.update'), ['delivery_fee' => 200, 'story_note' => str_repeat('a', 3001)])
            ->assertSessionHasErrors('story_note');
    }
}
