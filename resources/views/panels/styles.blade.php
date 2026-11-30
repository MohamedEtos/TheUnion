<!-- BEGIN: Vendor CSS-->
@if ($configData['direction'] === 'rtl' && isset($configData['direction']))
  <link rel="stylesheet" href="{{ asset('vendors/css/vendors-rtl.min.css') }}" />
@else
  <link rel="stylesheet" href="{{ asset('vendors/css/vendors.min.css') }}" />
@endif

@yield('vendor-style')
<!-- END: Vendor CSS-->

<!-- BEGIN: Google Font Alexandria -->
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=Alexandria:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
<!-- END: Google Font Alexandria -->

<!-- BEGIN: Theme CSS-->
 
@vite('resources/css/CustomStyle.css')
@vite('resources/scss/core.scss')
@vite('resources/scss/base/themes/dark-layout.scss')
@vite('resources/scss/base/themes/bordered-layout.scss')
@vite('resources/scss/base/themes/semi-dark-layout.scss')

@php $configData = Helper::applClasses(); @endphp

<!-- BEGIN: Page CSS-->
@if ($configData['mainLayoutType'] === 'horizontal')
  @vite('resources/scss/base/core/menu/menu-types/horizontal-menu.scss')
@else
  @vite('resources/scss/base/core/menu/menu-types/vertical-menu.scss')
@endif

{{-- Page Styles --}}
@yield('page-style')

<!-- laravel style -->
@vite('resources/scss/overrides.scss')

<!-- BEGIN: Custom CSS-->

@if ($configData['direction'] === 'rtl' && isset($configData['direction']))
  @vite('resources/scss/base/custom-rtl.scss')
  @vite('resources/assets/scss/style-rtl.scss')

@else
  {{-- user custom styles --}}
  @vite('resources/assets/scss/style.scss')
@endif
