<?php

namespace App\Support;

/** The questions shown on the home page; the same text feeds the FAQ structured data and /llms.txt. */
class Faq
{
    /** @return list<array{q:string,a:string}> in the current language */
    public static function items(): array
    {
        $items = [];
        foreach (range(1, 8) as $i) {
            $answer = __('app.faq.a'.$i, ['mark' => pct(config('zirak.pass_mark'))]);
            if ($i === 4 && config('zirak.subscription.enabled')) {
                $answer .= ' '.__('app.faq.a4_plan', ['price' => afn((int) config('zirak.subscription.price_afn')), 'days' => n(config('zirak.subscription.days'))]);
            }
            $items[] = ['q' => __('app.faq.q'.$i), 'a' => $answer];
        }

        return $items;
    }

    public static function schema(): array
    {
        return [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($item) => [
                '@type' => 'Question', 'name' => $item['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['a']],
            ], self::items()),
        ];
    }
}
