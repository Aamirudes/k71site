@extends((($manifest['id'] ?? '') !== 'earth-and-grain' && view()->exists('storefront.themes.bespoke.' . ($manifest['id'] ?? '') . '.collection')) ? 'storefront.themes.bespoke_shell' : 'storefront.themes.layout')

@section('theme_content')
@php
    $themeId = $manifest['id'] ?? 'maison-elite';
    $customThemeCol = ($themeId !== 'earth-and-grain') ? ('storefront.themes.bespoke.' . $themeId . '.collection') : '';
    $arch = $manifest['layout']['page_architecture'] ?? 'editorial-runway';
    $archColView = 'storefront.themes.collections.' . $arch;
@endphp

@if($customThemeCol !== '' && view()->exists($customThemeCol))
    @include($customThemeCol)
@elseif(view()->exists($archColView))
    @include($archColView)
@else
    @include('storefront.themes.collections.editorial-runway')
@endif
@endsection
