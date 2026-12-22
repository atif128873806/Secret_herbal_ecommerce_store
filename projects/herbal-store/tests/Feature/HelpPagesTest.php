<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Setting;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HelpPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_faq_drawer_and_contact_topic_leads_to_a_group_of_questions(): void
    {
        $faq = $this->get(route('pages.faq'))->assertOk()
            ->assertSeeInOrder(['Ordering and paying', 'Do I need an account?', 'Which areas do you deliver to?', 'How are refunds paid?', 'not a medical diagnosis']);
        $contact = $this->get(route('pages.contact'))->assertOk();

        foreach (['ordering', 'delivery', 'returns', 'choosing'] as $topic) {
            $faq->assertSee('href="#'.$topic.'"', false)->assertSee('id="'.$topic.'"', false);
            $contact->assertSee(route('pages.faq').'#'.$topic, false);
        }

        preg_match_all('/\sid="([^"]+)"/', $faq->getContent(), $ids);
        $this->assertSame([], array_diff_assoc($ids[1], array_unique($ids[1])));
    }

    public function test_faq_search_box_stays_hidden_until_the_script_runs(): void
    {
        $this->get(route('pages.faq'))->assertOk()->assertSee('data-faq-search hidden', false);
    }

    public function test_faq_answers_follow_store_settings_and_sample_content(): void
    {
        $this->get(route('pages.faq'))->assertSee('Our delivery areas are being confirmed')->assertDontSee('Are the reviews and results on this site real?');

        $this->seed(ProductSeeder::class);
        Setting::set('delivery_areas', 'Lahore, Multan');
        $this->get(route('pages.faq'))->assertSee('We currently deliver to: Lahore, Multan.')->assertSee('Are the reviews and results on this site real?');

        Product::query()->update(['is_demo' => false]);
        $this->get(route('pages.faq'))->assertDontSee('Are the reviews and results on this site real?');
    }

    public function test_contact_page_says_details_are_coming_when_none_are_saved(): void
    {
        Setting::set('store_hours', 'Mon-Sat, 10am-7pm');

        $this->get(route('pages.contact'))->assertOk()
            ->assertSee('will be published here before launch')
            ->assertSee('Mon-Sat, 10am-7pm')
            ->assertDontSee('WhatsApp us')
            ->assertDontSee('mailto:', false)
            ->assertDontSee('tel:', false);
    }

    public function test_contact_topics_start_a_message_on_whatsapp_or_by_email(): void
    {
        Setting::set('store_contact_email', 'care@secretherbals.test');
        $this->get(route('pages.contact'))->assertOk()
            ->assertSee('mailto:care@secretherbals.test?subject=A%20delivery', false)
            ->assertDontSee('will be published here before launch');

        Setting::set('store_whatsapp', '+92 300 1234567');
        $this->get(route('pages.contact'))->assertOk()
            ->assertSee('https://wa.me/923001234567?text=Hello%20Secret%20Herbals.%20I%20have%20a%20question%20about%20a%20delivery.', false)
            ->assertDontSee('?subject=', false);
    }

    public function test_a_whatsapp_number_too_short_to_link_is_shown_as_text(): void
    {
        Setting::set('store_whatsapp', '12345');

        $this->get(route('pages.contact'))->assertOk()->assertSee('12345')->assertDontSee('wa.me')->assertDontSee('Chat with us on WhatsApp');
    }
}
