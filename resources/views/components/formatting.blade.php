{{--
    Formatting helpers for dates and currency.
    Use these in your views:
    
    Format date: @include('components.formatting', ['action' => 'date', 'value' => $dateObject])
    Format currency: @include('components.formatting', ['action' => 'currency', 'value' => $amount])
--}}

@if($action === 'date' && isset($value))
    @php
        $format = $date_format ?? 'd/m/Y';
        if ($value instanceof \Carbon\Carbon || $value instanceof \DateTime) {
            echo $value->format($format);
        } else {
            echo $value;
        }
    @endphp
@elseif($action === 'currency' && isset($value))
    @php
        $display = $currency_display ?? 'code';
        $symbol = $currency_symbol ?? 'ETB';
        $formatted = number_format((float) $value, 2);
        $locale = app()->getLocale();
        
        if ($display === 'name') {
            $name = $locale === 'am' ? 'ብር' : 'Birr';
            echo $formatted . ' ' . $name;
        } else {
            $code = $locale === 'am' ? 'ኢትብ' : 'ETB';
            echo $code . ' ' . $formatted;
        }
    @endphp
@endif
