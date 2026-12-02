{{-- BEGIN: Customizer --}}
<div class="customizer d-none d-md-block">

  <a class="customizer-toggle d-flex align-items-center justify-content-center" href="javascript:void(0);">
    <i class="spinner" data-feather="settings"></i>
  </a>

  <div class="customizer-content">
    <!-- Customizer header -->
    <div class="customizer-header px-2 pt-1 pb-0 position-relative">
      <h4 class="mb-0">Theme Customizer</h4>
      <p class="m-0">Customize & Preview in Real Time</p>

      <a class="customizer-close" href="javascript:void(0);"><i data-feather="x"></i></a>
    </div>

    <hr />

    <!-- Styling & Text Direction -->
    <div class="customizer-styling-direction px-2">
      <p class="fw-bold">Skin</p>
      <div class="d-flex">
        <div class="form-check me-1">
          <input type="radio" id="skinlight" name="skinradio" class="form-check-input layout-name" checked="" data-layout="">
          <label class="form-check-label" for="skinlight">Light</label>
        </div>
        <div class="form-check me-1">
          <input type="radio" id="skinbordered" name="skinradio" class="form-check-input layout-name" data-layout="bordered-layout">
          <label class="form-check-label" for="skinbordered">Bordered</label>
        </div>
        <div class="form-check me-1">
          <input type="radio" id="skindark" name="skinradio" class="form-check-input layout-name" data-layout="dark-layout">
          <label class="form-check-label" for="skindark">Dark</label>
        </div>
        <div class="form-check">
          <input type="radio" id="skinsemidark" name="skinradio" class="form-check-input layout-name" data-layout="semi-dark-layout">
          <label class="form-check-label" for="skinsemidark">Semi Dark</label>
        </div>
      </div>
    </div>

    <hr />

    <!-- Primary Color -->
    <div class="customizer-primary-color px-2">
      <div class="d-flex justify-content-between align-items-center mb-50">
        <p class="fw-bold mb-0">Primary Color</p>
        <button type="button" id="reset-primary-color" class="btn btn-sm btn-outline-secondary py-25 px-50">Reset</button>
      </div>
      <div class="d-flex align-items-center flex-wrap gap-50" id="customizer-primary-colors">
        <span class="color-box border selected" data-primary-color="#7367f0" style="background-color: #7367f0;" title="Default (#7367f0)"></span>
        <span class="color-box border" data-primary-color="#10a2d5" style="background-color: #10a2d5;" title="Blue (#10a2d5)"></span>
        <span class="color-box border" data-primary-color="#e31e24" style="background-color: #e31e24;" title="Red (#e31e24)"></span>
        <span class="color-box border" data-primary-color="#28c76f" style="background-color: #28c76f;" title="Green (#28c76f)"></span>
        <span class="color-box border" data-primary-color="#ff9f43" style="background-color: #ff9f43;" title="Orange (#ff9f43)"></span>
        <span class="color-box border" data-primary-color="#00cfe8" style="background-color: #00cfe8;" title="Cyan (#00cfe8)"></span>
        <span class="color-box border" data-primary-color="#4b4b4b" style="background-color: #4b4b4b;" title="Dark (#4b4b4b)"></span>
        <input type="color" id="customizer-primary-picker" class="form-control form-control-color p-0" value="#7367f0" style="width: 30px; height: 24px; cursor: pointer;" title="Custom Color" />
      </div>
    </div>

    <hr />

    <!-- Menu -->
    <div class="customizer-menu px-2">
      <div id="customizer-menu-collapsible" class="d-flex">
        <p class="fw-bold me-auto m-0">Menu Collapsed</p>
        <div class="form-check form-check-primary form-switch">
          <input type="checkbox" class="form-check-input" id="collapse-sidebar-switch">
          <label class="form-check-label" for="collapse-sidebar-switch"></label>
        </div>
      </div>
    </div>
    <hr />

    <!-- Layout Width -->
    <div class="customizer-footer px-2">
      <p class="fw-bold">Layout Width</p>
      <div class="d-flex">
        <div class="form-check me-1">
          <input type="radio" id="layout-width-full" name="layoutWidth" class="form-check-input" checked="">
          <label class="form-check-label" for="layout-width-full">Full Width</label>
        </div>
        <div class="form-check me-1">
          <input type="radio" id="layout-width-boxed" name="layoutWidth" class="form-check-input">
          <label class="form-check-label" for="layout-width-boxed">Boxed</label>
        </div>
      </div>
    </div>
    <hr />

    <!-- Navbar -->
    <div class="customizer-navbar px-2">
      <div id="customizer-navbar-colors">
        <p class="fw-bold">Navbar Color</p>
        <ul class="list-inline unstyled-list">
          <li class="color-box bg-white border selected" data-navbar-default=""></li>
          <li class="color-box bg-primary" data-navbar-color="bg-primary"></li>
          <li class="color-box bg-secondary" data-navbar-color="bg-secondary"></li>
          <li class="color-box bg-success" data-navbar-color="bg-success"></li>
          <li class="color-box bg-danger" data-navbar-color="bg-danger"></li>
          <li class="color-box bg-info" data-navbar-color="bg-info"></li>
          <li class="color-box bg-warning" data-navbar-color="bg-warning"></li>
          <li class="color-box bg-dark" data-navbar-color="bg-dark"></li>
        </ul>
      </div>

      <p class="navbar-type-text fw-bold">Navbar Type</p>
      <div class="d-flex">
        <div class="form-check me-1">
          <input type="radio" id="nav-type-floating" name="navType" class="form-check-input" checked="">
          <label class="form-check-label" for="nav-type-floating">Floating</label>
        </div>
        <div class="form-check me-1">
          <input type="radio" id="nav-type-sticky" name="navType" class="form-check-input">
          <label class="form-check-label" for="nav-type-sticky">Sticky</label>
        </div>
        <div class="form-check me-1">
          <input type="radio" id="nav-type-static" name="navType" class="form-check-input">
          <label class="form-check-label" for="nav-type-static">Static</label>
        </div>
        <div class="form-check">
          <input type="radio" id="nav-type-hidden" name="navType" class="form-check-input">
          <label class="form-check-label" for="nav-type-hidden">Hidden</label>
        </div>
      </div>
    </div>
    <hr />

    <!-- Footer -->
    <div class="customizer-footer px-2">
      <p class="fw-bold">Footer Type</p>
      <div class="d-flex">
        <div class="form-check me-1">
          <input type="radio" id="footer-type-sticky" name="footerType" class="form-check-input">
          <label class="form-check-label" for="footer-type-sticky">Sticky</label>
        </div>
        <div class="form-check me-1">
          <input type="radio" id="footer-type-static" name="footerType" class="form-check-input" checked="">
          <label class="form-check-label" for="footer-type-static">Static</label>
        </div>
        <div class="form-check me-1">
          <input type="radio" id="footer-type-hidden" name="footerType" class="form-check-input">
          <label class="form-check-label" for="footer-type-hidden">Hidden</label>
        </div>
      </div>
    </div>
  </div>
</div>
{{-- End: Customizer --}}
