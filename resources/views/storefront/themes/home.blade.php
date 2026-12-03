@extends((($manifest['id'] ?? '') !== 'earth-and-grain' && view()->exists('storefront.themes.bespoke.' . ($manifest['id'] ?? '') . '.home')) ? 'storefront.themes.bespoke_shell' : 'storefront.themes.layout')

@section('theme_content')
@php
    $themeId = $manifest['id'] ?? 'maison-elite';
    $customThemeHome = ($themeId !== 'earth-and-grain') ? ('storefront.themes.bespoke.' . $themeId . '.home') : '';
    $arch = $manifest['layout']['page_architecture'] ?? 'editorial-runway';
    $archView = 'storefront.themes.architectures.' . $arch;
@endphp

@if($customThemeHome !== '' && view()->exists($customThemeHome))
    @include($customThemeHome)
@elseif(view()->exists($archView))
    @include($archView)
    @if(!empty($manifest['layout']['show_flagship_band']))
        @include('storefront.themes.partials.flagship_band')
    @endif
@else
    @include('storefront.themes.partials.sections')
@endif
@endsection
