<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MessageTemplate extends Model
{
    protected $fillable = ['name', 'body'];

    /** Replace {name}, {date}, {plan}, {reference}, {total} for one subscription. */
    public function render(?Subscription $s = null): string
    {
        $b = config('arusuvai.brand');

        return strtr($this->body, [
            '{name}'      => $s ? explode(' ', trim($s->name))[0] : 'Customer',
            '{date}'      => $s ? $s->end_date->format('d M') : now()->addDays(5)->format('d M'),
            '{plan}'      => $s->plan_name ?? '',
            '{reference}' => $s->reference ?? '',
            '{total}'     => $s ? 'AED ' . $s->total : '',
            '{book_url}'  => route('book'),
            '{menu_url}'  => route('menu'),
            '{change_url}' => route('meal-change'),
            '{support}'   => $b['support'],
            '{delivery}'  => $b['delivery'],
            '{location}'  => $b['location'],
        ]);
    }
}
