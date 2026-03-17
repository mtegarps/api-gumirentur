<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            // General
            ['key' => 'app_name',          'value' => 'Car Rental Indonesia',                         'type' => 'string',  'group' => 'general'],
            ['key' => 'app_description',   'value' => 'Layanan penyewaan mobil terpercaya di Indonesia','type' => 'text',   'group' => 'general'],
            ['key' => 'min_rental_days',   'value' => '1',                                             'type' => 'number',  'group' => 'general'],
            ['key' => 'max_rental_days',   'value' => '30',                                            'type' => 'number',  'group' => 'general'],
            ['key' => 'delivery_fee',      'value' => '50000',                                         'type' => 'number',  'group' => 'general'],
            ['key' => 'tax_percentage',    'value' => '0',                                             'type' => 'number',  'group' => 'general'],

            // Contact
            ['key' => 'contact_email',     'value' => 'info@carrental.com',    'type' => 'string', 'group' => 'contact'],
            ['key' => 'contact_phone',     'value' => '021-5551234',           'type' => 'string', 'group' => 'contact'],
            ['key' => 'contact_whatsapp',  'value' => '6281234567890',         'type' => 'string', 'group' => 'contact'],
            ['key' => 'contact_address',   'value' => 'Jl. Sudirman No. 123, Jakarta Pusat', 'type' => 'text', 'group' => 'contact'],

            // Payment
            ['key' => 'bank_name_1',            'value' => 'Bank BCA',              'type' => 'string', 'group' => 'payment'],
            ['key' => 'bank_account_number_1',  'value' => '1234567890',            'type' => 'string', 'group' => 'payment'],
            ['key' => 'bank_account_holder_1',  'value' => 'PT Car Rental Indonesia','type' => 'string', 'group' => 'payment'],
            ['key' => 'bank_name_2',            'value' => 'Bank Mandiri',          'type' => 'string', 'group' => 'payment'],
            ['key' => 'bank_account_number_2',  'value' => '0987654321',            'type' => 'string', 'group' => 'payment'],
            ['key' => 'bank_account_holder_2',  'value' => 'PT Car Rental Indonesia','type' => 'string', 'group' => 'payment'],
            ['key' => 'payment_deadline_hours', 'value' => '24',                    'type' => 'number', 'group' => 'payment'],

            // Notification
            ['key' => 'enable_email_notification', 'value' => 'true',  'type' => 'boolean', 'group' => 'notification'],
            ['key' => 'enable_sms_notification',   'value' => 'false', 'type' => 'boolean', 'group' => 'notification'],
            ['key' => 'pickup_reminder_hours',     'value' => '24',    'type' => 'number',  'group' => 'notification'],
            ['key' => 'return_reminder_hours',     'value' => '6',     'type' => 'number',  'group' => 'notification'],

            // About Page
            ['key' => 'about_tagline',         'value' => 'Enjoy Your Trip',                                                                   'type' => 'string', 'group' => 'about'],
            ['key' => 'about_description',     'value' => 'We are a company engaged in transportation, offering products and services for your travel needs. Running for 5 years with professional work ethic and honesty as our foundation.', 'type' => 'text', 'group' => 'about'],
            ['key' => 'about_mission',         'value' => 'Travel comfort is the most important thing for us. We provide the best service - professional, honest, and timely. We are always flexible to follow your wishes. You are satisfied and we are very happy.', 'type' => 'text', 'group' => 'about'],
            ['key' => 'about_vision',          'value' => 'A desire to make our company the first choice in transportation travel and always want to provide a good relationship with our customers and be memorable.', 'type' => 'text', 'group' => 'about'],
            ['key' => 'about_goals',           'value' => 'To become a transportation company that has high integrity & professionalism. The interests of consumers are the most important thing, and strive to always provide what consumers want.', 'type' => 'text', 'group' => 'about'],
            ['key' => 'about_works',           'value' => 'In the first year of our establishment and until now, we have made quite a bit of progress, from the increase in customers, customers who always reorder to us, and new customers who finally also prefer to stay with us.', 'type' => 'text', 'group' => 'about'],
            ['key' => 'about_stat_years',      'value' => '5+',    'type' => 'string', 'group' => 'about'],
            ['key' => 'about_stat_clients',    'value' => '1000+', 'type' => 'string', 'group' => 'about'],
            ['key' => 'about_stat_fleet',      'value' => '50+',   'type' => 'string', 'group' => 'about'],
            ['key' => 'about_stat_satisfaction','value' => '100%', 'type' => 'string', 'group' => 'about'],
            ['key' => 'about_services',        'value' => "RENT (City Car, Hi Ace, Elf, Medium & Big Bus)\nCity Tour / Tourism\nBusiness / Official Travel\nWedding (Premium & Luxury Car)", 'type' => 'text', 'group' => 'about'],
            ['key' => 'about_city',            'value' => 'Bandung City',  'type' => 'string', 'group' => 'about'],
            ['key' => 'about_city_description','value' => 'We are located in Bandung City and can be easily accessed.', 'type' => 'text', 'group' => 'about'],

            // Contact Page
            ['key' => 'contact_office_address', 'value' => "Jl. Dili No.19, Antapani Kidul,\nKec. Antapani, Kota Bandung,\nJawa Barat 40291", 'type' => 'text', 'group' => 'contact'],
            ['key' => 'contact_maps_embed',     'value' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3960.5!2d107.6634!3d-6.9172!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e68e6395c8e9d3b%3A0x1!2sJl.+Dili+No.19%2C+Antapani+Kidul!5e0!3m2!1sen!2sid!4v1234567890', 'type' => 'text', 'group' => 'contact'],
            ['key' => 'contact_hours_weekday',  'value' => '8:00 AM - 8:00 PM',  'type' => 'string', 'group' => 'contact'],
            ['key' => 'contact_hours_weekend',  'value' => '9:00 AM - 6:00 PM',  'type' => 'string', 'group' => 'contact'],
            ['key' => 'contact_emergency',      'value' => 'Buka 24 Jam untuk Layanan Darurat', 'type' => 'string', 'group' => 'contact'],

            // City Tours Page
            ['key' => 'tours_enabled',         'value' => 'true',  'type' => 'boolean', 'group' => 'tours'],
            ['key' => 'tours_page_title',      'value' => 'Curated City Tours', 'type' => 'string', 'group' => 'tours'],
            ['key' => 'tours_page_description','value' => "Explore Indonesia's most beautiful destinations with our professional tour guides, comfortable vehicles, and carefully crafted itineraries", 'type' => 'text', 'group' => 'tours'],
            ['key' => 'tours_data',            'value' => '[{"id":1,"title":"Jakarta Heritage Tour","duration":"8 hours","price":850000,"capacity":"1-6 people","rating":4.8,"reviews":124,"image":"https://images.unsplash.com/photo-1555217851-85f51db3f3aa?w=800&h=600&fit=crop","description":"Explore Jakarta\'s rich history and culture with visits to National Monument, Old Town (Kota Tua), and traditional markets.","highlights":["National Monument (Monas)","Kota Tua & Museum Fatahillah","Istiqlal Mosque","Jakarta Cathedral","Traditional Food Tour"],"includes":["Professional Tour Guide","Air-conditioned Vehicle","Entrance Tickets","Lunch","Mineral Water"]},{"id":2,"title":"Bali Island Adventure","duration":"12 hours","price":1200000,"capacity":"1-6 people","rating":4.9,"reviews":256,"image":"https://images.unsplash.com/photo-1537996194471-e657df975ab4?w=800&h=600&fit=crop","description":"Discover Bali\'s most iconic temples, rice terraces, waterfalls, and pristine beaches in one unforgettable day.","highlights":["Tanah Lot Temple","Tegalalang Rice Terrace","Tegenungan Waterfall","Ubud Monkey Forest","Seminyak Beach"],"includes":["English-speaking Guide","Private AC Car","All Entrance Fees","Lunch & Refreshments","Hotel Pickup & Drop-off"]}]', 'type' => 'json', 'group' => 'tours'],
        ];

        foreach ($settings as $setting) {
            Setting::create($setting);
        }
    }
}
