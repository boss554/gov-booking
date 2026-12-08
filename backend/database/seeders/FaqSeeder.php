<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;

/** Starting FAQ for the Plan your visit page; edited afterwards in Admin → FAQs. */
class FaqSeeder extends Seeder
{
    public function run(): void
    {
        if (Faq::query()->exists()) {
            return;
        }

        $faqs = [
            ['Can I re-enter a library chamber?', 'No. Each of the six chambers can be entered once per ticket. Once you have visited all six, library access closes for that ticket; the submarine and light show are unaffected.'],
            ['What if I only want to walk the garden?', 'Book without choosing any venue. Every booking includes the garden and campus pass, so you pay only the garden price.'],
            ['I did not use my ticket. Can I use it tomorrow?', 'No. Tickets are valid only on the booked day and expire automatically once that day has passed.'],
            ['How do I show my ticket?', 'Open My tickets on your phone or print the confirmation. Staff scan the barcode at each entrance and exit.'],
            ['Do children need their own ticket?', 'Yes, every visitor aged 3 and above gets their own barcode so entries can be tracked. Children under 3 enter free and do not need a ticket.'],
            ['Which price applies to me?', 'Indian nationals pay the Indian rate; everyone else pays the foreign national rate. The rate comes from the country in your booking details and can be changed per visitor.'],
            ['Can I cancel a booking?', 'Yes, from My tickets, as long as the visit day has not passed and no ticket in the booking has been scanned.'],
        ];

        foreach ($faqs as $i => [$question, $answer]) {
            Faq::create(['question' => $question, 'answer' => $answer, 'sort_order' => $i]);
        }
    }
}
