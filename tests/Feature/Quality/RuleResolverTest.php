<?php

use App\Models\Buyer;
use App\Models\Factory;
use App\Models\Style;
use App\Models\TlsRule;
use App\Services\Quality\RuleResolverService;

it('resolves rules with precedence: style > buyer > factory > config fallback', function (): void {
    $factory = Factory::create(['code' => 'FAC-R', 'name' => 'Rule Factory']);
    $buyer = Buyer::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'code' => 'HM', 'name' => 'H&M']);
    $style = Style::withoutGlobalScopes()->create([
        'factory_id' => $factory->id,
        'buyer_id' => $buyer->id,
        'style_no' => 'SH-100',
        'name' => 'Oxford Shirt',
    ]);

    $resolver = new RuleResolverService;

    // 1. Config fallback when no DB rules exist
    $fallback = $resolver->resolve($factory->id, $buyer->id, $style->id);
    expect($fallback->sample_size)->toBe(7);

    // 2. Factory default rule overrides fallback
    $factoryRule = TlsRule::withoutGlobalScopes()->create([
        'factory_id' => $factory->id,
        'name' => 'Factory Rule',
        'sample_size' => 10,
    ]);
    expect($resolver->resolve($factory->id, $buyer->id, $style->id)->id)->toBe($factoryRule->id);

    // 3. Buyer rule overrides factory rule
    $buyerRule = TlsRule::withoutGlobalScopes()->create([
        'factory_id' => $factory->id,
        'buyer_id' => $buyer->id,
        'name' => 'Buyer Strict Rule',
        'sample_size' => 12,
    ]);
    expect($resolver->resolve($factory->id, $buyer->id, $style->id)->id)->toBe($buyerRule->id);

    // 4. Style rule overrides buyer rule
    $styleRule = TlsRule::withoutGlobalScopes()->create([
        'factory_id' => $factory->id,
        'buyer_id' => $buyer->id,
        'style_id' => $style->id,
        'name' => 'Style Critical Rule',
        'sample_size' => 15,
    ]);
    expect($resolver->resolve($factory->id, $buyer->id, $style->id)->id)->toBe($styleRule->id);
});
