<!-- BEGIN: Vendor JS-->
<script src="{{ asset('vendors/js/vendors.min.js') }}"></script>
<!-- BEGIN Vendor JS-->
<!-- BEGIN: Page Vendor JS-->
<script src="{{asset('vendors/js/ui/jquery.sticky.js')}}"></script>
@yield('vendor-script')
<!-- END: Page Vendor JS-->
<!-- BEGIN: Theme JS-->
@vite('resources/js/core/app-menu.js')
@vite('resources/js/core/app.js')

<!-- custome scripts file for user -->
@vite('resources/assets/js/scripts.js')

@if($configData['blankPage'] === false)
@vite('resources/js/scripts/customizer.js')
@endif
<!-- END: Theme JS-->
<!-- BEGIN: Page JS-->
@yield('page-script')
<!-- END: Page JS-->
