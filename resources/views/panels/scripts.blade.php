<!-- BEGIN VENDOR JS-->
<script src="{{asset('js/vendors.min.js')}}"></script>
<!-- BEGIN VENDOR JS-->
<!-- BEGIN PAGE VENDOR JS-->
@yield('vendor-script')
<!-- END PAGE VENDOR JS-->
<!-- BEGIN THEME  JS-->

<script src="{{asset('js/plugins.js')}}"></script>
<script src="{{asset('js/search.js')}}"></script>
<script src="{{asset('js/custom/custom-script.js')}}"></script>
@if ($configData['isCustomizer']=== true)
<script src="{{asset('js/scripts/customizer.js')}}"></script>
@endif

<script>
@if (session()->has('success'))
setTimeout(function () {
  M.toast({ html: "Success, {{Session::get('success')}}" })
}, 2000)
@elseif(session()->has('warning'))
setTimeout(function () {
  M.toast({ html: "Warning, {{Session::get('warning')}}" })
}, 2000)
@elseif(session()->has('danger'))
setTimeout(function () {
  M.toast({ html: "Danger, {{Session::get('danger')}}" })
}, 2000)
@endif

</script>
<!-- END THEME  JS-->
<!-- BEGIN PAGE LEVEL JS-->
@yield('page-script')
