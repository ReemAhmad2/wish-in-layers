{{-- نفس المبلغ بالدولار وبالليرة. first: العملة الأساسية، والتانية بتبيّن تحتها أصغر --}}
@props(['amounts', 'first' => 'usd', 'tone' => false])
<span {{ $attributes->class('both') }}><x-money :amount="$amounts[$first]" :currency="$first" :tone="$tone"/><small><x-money :amount="$amounts[\App\Support\Money::other($first)]" :currency="\App\Support\Money::other($first)" :tone="$tone"/></small></span>
