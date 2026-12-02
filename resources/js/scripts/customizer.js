/*=========================================================================================
  File Name: customizer.js
  Description: Template customizer js.
  ----------------------------------------------------------------------------------------
  Item Name: Vuexy  - Vuejs, HTML & Laravel Admin Dashboard Template
  Author: Pixinvent
  Author URL: hhttp://www.themeforest.net/user/pixinvent
==========================================================================================*/

(function (window, document, $) {
  'use strict';

  var html = $('html'),
    body = $('body'),
    // appContent = $('.app-content'),
    mainMenu = $('.main-menu'),
    menuType = body.attr('data-menu'),
    footer = $('.footer'),
    navbar = $('.header-navbar'),
    horizontalNavbar = $('.horizontal-menu-wrapper .header-navbar'),
    navBarShadow = $('.header-navbar-shadow'),
    collapseSidebar = $('#collapse-sidebar-switch'),
    contentWrapper = $('.content-wrapper'),
    contentAreaWrapper = $('.content-area-wrapper'),
    customizer = $('.customizer'),
    flag = 0,
    SETTINGS_KEY = 'theunion_site_customizer_settings';

  function loadSiteSettings() {
    try {
      var raw = localStorage.getItem(SETTINGS_KEY);
      return raw ? JSON.parse(raw) : {};
    } catch (e) {
      return {};
    }
  }

  function saveSiteSetting(key, value) {
    try {
      var settings = loadSiteSettings();
      settings[key] = value;
      localStorage.setItem(SETTINGS_KEY, JSON.stringify(settings));
    } catch (e) {}
  }

  var DEFAULT_PRIMARY_COLOR = '#7367f0';

  function hexToRgb(hex) {
    var clean = String(hex || '').replace('#', '');
    if (clean.length === 3) {
      clean = clean[0] + clean[0] + clean[1] + clean[1] + clean[2] + clean[2];
    }
    var num = parseInt(clean, 16);
    if (Number.isNaN(num)) return { r: 115, g: 103, b: 240 };
    return {
      r: (num >> 16) & 255,
      g: (num >> 8) & 255,
      b: num & 255,
    };
  }

  function darkenHex(hex, amount) {
    var rgb = hexToRgb(hex);
    var r = Math.max(0, Math.round(rgb.r * (1 - amount)));
    var g = Math.max(0, Math.round(rgb.g * (1 - amount)));
    var b = Math.max(0, Math.round(rgb.b * (1 - amount)));
    return '#' + [r, g, b].map(function (c) { return c.toString(16).padStart(2, '0'); }).join('');
  }

  function applyPrimaryColor(hex) {
    var normalized = /^#[0-9a-f]{6}$/i.test(String(hex || '')) ? String(hex).toLowerCase() : DEFAULT_PRIMARY_COLOR;
    var existingStyle = document.getElementById('customizer-primary-style');

    $('#customizer-primary-colors .color-box').removeClass('selected');
    $('#customizer-primary-colors .color-box[data-primary-color="' + normalized + '"]').addClass('selected');
    $('#customizer-primary-picker').val(normalized);

    if (normalized === DEFAULT_PRIMARY_COLOR) {
      if (existingStyle) existingStyle.remove();
      return;
    }

    var rgb = hexToRgb(normalized);
    var rgbStr = rgb.r + ', ' + rgb.g + ', ' + rgb.b;
    var darker = darkenHex(normalized, 0.12);

    var css = `
      :root {
        --bs-primary: ${normalized};
        --bs-primary-rgb: ${rgbStr};
        --bs-link-color: ${normalized};
        --bs-link-hover-color: ${darker};
      }
      .text-primary, a.text-primary:hover, a.text-primary:focus { color: ${normalized} !important; }
      .bg-primary { background-color: ${normalized} !important; }
      .border-primary { border-color: ${normalized} !important; }
      .bg-light-primary, .badge-light-primary {
        background-color: rgba(${rgbStr}, 0.12) !important;
        color: ${normalized} !important;
      }
      .btn-primary {
        background-color: ${normalized} !important;
        border-color: ${normalized} !important;
        color: #fff !important;
      }
      .btn-primary:hover, .btn-primary:focus, .btn-primary:active {
        background-color: ${darker} !important;
        border-color: ${darker} !important;
        box-shadow: 0 8px 25px -8px ${normalized} !important;
      }
      .btn-outline-primary {
        border-color: ${normalized} !important;
        color: ${normalized} !important;
      }
      .btn-outline-primary:hover, .btn-outline-primary:focus, .btn-outline-primary:active {
        background-color: rgba(${rgbStr}, 0.08) !important;
        color: ${normalized} !important;
      }
      .form-check-input:checked {
        background-color: ${normalized} !important;
        border-color: ${normalized} !important;
      }
      .form-control:focus, .form-select:focus {
        border-color: ${normalized} !important;
      }
      .main-menu.menu-light .navigation > li.active > a,
      .main-menu.menu-dark .navigation > li.active > a {
        background: linear-gradient(118deg, ${normalized}, rgba(${rgbStr}, 0.7)) !important;
        box-shadow: 0 0 10px 1px rgba(${rgbStr}, 0.7) !important;
      }
      .horizontal-menu .header-navbar.navbar-horizontal ul#main-menu-navigation > li.active > a {
        background: linear-gradient(118deg, ${normalized}, rgba(${rgbStr}, 0.7)) !important;
        box-shadow: 0 0 6px 1px rgba(${rgbStr}, 0.6) !important;
      }
      .customizer .customizer-toggle { background: ${normalized} !important; }
      .page-item.active .page-link {
        background-color: ${normalized} !important;
        border-color: ${normalized} !important;
      }
      .progress-bar { background-color: ${normalized} !important; }
      .nav-pills .nav-link.active {
        background-color: ${normalized} !important;
        border-color: ${normalized} !important;
      }
      #print-admin-section .admin-item-done {
        background-color: rgba(${rgbStr}, 0.07) !important;
      }
    `;

    if (!existingStyle) {
      existingStyle = document.createElement('style');
      existingStyle.id = 'customizer-primary-style';
      document.head.appendChild(existingStyle);
    }
    existingStyle.textContent = css;
  }

  $('#customizer-primary-colors').on('click', '.color-box', function () {
    var color = $(this).data('primary-color');
    applyPrimaryColor(color);
    saveSiteSetting('primaryColor', color);
  });

  $('#customizer-primary-picker').on('input change', function () {
    var color = $(this).val();
    applyPrimaryColor(color);
    saveSiteSetting('primaryColor', color);
  });

  $('#reset-primary-color').on('click', function () {
    applyPrimaryColor(DEFAULT_PRIMARY_COLOR);
    saveSiteSetting('primaryColor', DEFAULT_PRIMARY_COLOR);
  });

  // Customizer toggle & close button click events  [Remove customizer code from production]
  $('.customizer-toggle').on('click', function (e) {
    e.preventDefault();
    $(customizer).toggleClass('open');
  });
  $('.customizer-close').on('click', function () {
    $(customizer).removeClass('open');
  });

  // perfect scrollbar for customizer
  if ($('.customizer-content').length > 0) {
    var customizer_content = new PerfectScrollbar('.customizer-content');
  }

  /***** Skin Options *****/
  $('.layout-name').on('click', function () {
    var $this = $(this);
    var currentLayout = $this.data('layout');
    html.removeClass('dark-layout bordered-layout semi-dark-layout').addClass(currentLayout);
    if (currentLayout === '') {
      mainMenu.removeClass('menu-dark').addClass('menu-light');
      navbar.removeClass('navbar-dark').addClass('navbar-light');
    } else if (currentLayout === 'dark-layout') {
      mainMenu.removeClass('menu-light').addClass('menu-dark');
      navbar.removeClass('navbar-light').addClass('navbar-dark');
    } else if (currentLayout === 'semi-dark-layout') {
      mainMenu.removeClass('menu-light').addClass('menu-dark');
      navbar.removeClass('navbar-dark').addClass('navbar-light');
    } else {
      mainMenu.removeClass('menu-dark').addClass('menu-light');
      navbar.removeClass('navbar-dark').addClass('navbar-light');
    }

    saveSiteSetting('skin', currentLayout);
    // $('.horizontal-menu .header-navbar.navbar-fixed').css({
    //   background: 'inherit',
    //   'box-shadow': 'inherit'
    // });
    // $('.horizontal-menu .horizontal-menu-wrapper.header-navbar').css('background', 'inherit');
  });

  // Default Skin Selected Based on Current Layout
  var layout = html.data('layout');
  $(".layout-name[data-layout='" + layout + "']").prop('checked', true);

  collapseSidebar.on('click', function () {
    $('.modern-nav-toggle').trigger('click');
    $('.main-menu').trigger('mouseleave');
  });

  // checks if main menu is collapsed by default
  if (body.hasClass('menu-collapsed')) {
    collapseSidebar.prop('checked', true);
  } else {
    collapseSidebar.prop('checked', false);
  }

  /***** Navbar Color Options *****/
  $('#customizer-navbar-colors .color-box').on('click', function () {
    var $this = $(this);
    $this.siblings().removeClass('selected');
    $this.addClass('selected');
    var navbarColor = $this.data('navbar-color');
    // changes navbar colors
    if (navbarColor) {
      body
        .find(navbar)
        .removeClass('bg-primary bg-secondary bg-success bg-danger bg-info bg-warning bg-dark')
        .addClass(navbarColor + ' navbar-dark');
    } else {
      body
        .find(navbar)
        .removeClass('bg-primary bg-secondary bg-success bg-danger bg-info bg-warning bg-dark navbar-dark');
    }
    if (html.hasClass('dark-layout')) {
      navbar.addClass('navbar-dark');
    }
    saveSiteSetting('navbarColor', navbarColor || '');
  });

  /***** Navbar Type *****/
  if (body.hasClass('horizontal-menu')) {
    $('.collapse_menu').removeClass('d-none');
    $('.collapse_sidebar').addClass('d-none');

    $('.menu_type').removeClass('d-none');
    $('.navbar_type').addClass('d-none');
    // Hides hidden option in Horizontal layout
    $('#nav-type-hidden').closest('div').css('display', 'none');

    $('#customizer-navbar-colors').hide();
    $('.customizer-menu').attr('style', 'display: none !important').next('hr').hide();
    $('.navbar-type-text').text('Nav Menu Types');
  }
  // Hides Navbar
  $('#nav-type-hidden').on('click', function () {
    navbar.addClass('d-none');
    navBarShadow.addClass('d-none');
    body.removeClass('navbar-static navbar-floating navbar-sticky').addClass('navbar-hidden');
    saveSiteSetting('navbarType', 'hidden');
  });
  // changes to Static navbar
  $('#nav-type-static').on('click', function () {
    if (body.hasClass('horizontal-layout')) {
      horizontalNavbar.removeClass('d-none floating-nav fixed-top navbar-fixed container-xxl');
      body.removeClass('navbar-hidden navbar-floating navbar-sticky').addClass('navbar-static');
    } else {
      navBarShadow.addClass('d-none');
      if (menuType === 'horizontal-menu') {
        horizontalNavbar.removeClass('d-none floating-nav fixed-top container-xxl').addClass('navbar-static-top');
      } else {
        navbar.removeClass('d-none floating-nav fixed-top container-xxl').addClass('navbar-static-top');
      }
      body.removeClass('navbar-hidden navbar-floating navbar-sticky').addClass('navbar-static');
    }
    saveSiteSetting('navbarType', 'static');
  });
  // change to floating navbar
  $('#nav-type-floating').on('click', function () {
    var $class;
    if (body.hasClass('horizontal-layout')) {
      if($('#layout-width-full').prop('checked')){
        $class = "floating-nav";
      }else{
        $class = "floating-nav container-xxl";
      }
      horizontalNavbar.removeClass('d-none fixed-top navbar-static-top').addClass($class);
      body.removeClass('navbar-static navbar-hidden navbar-sticky').addClass('navbar-floating');
    } else {
      if($('#layout-width-full').prop('checked')){
        $class = "floating-nav";
      }else{
        $class = "floating-nav container-xxl p-0";
      }
      navBarShadow.removeClass('d-none');
      if (menuType === 'horizontal-menu') {
        horizontalNavbar.removeClass('d-none navbar-static-top fixed-top').addClass($class);
      } else {
        navbar.removeClass('d-none navbar-static-top fixed-top').addClass($class);
      }
      body.removeClass('navbar-static navbar-hidden navbar-sticky').addClass('navbar-floating');
    }
    saveSiteSetting('navbarType', 'floating');
  });
  // changes to Static navbar
  $('#nav-type-sticky').on('click', function () {
    if (body.hasClass('horizontal-layout')) {
      horizontalNavbar
        .removeClass('d-none floating-nav navbar-static-top navbar-fixed container-xxl')
        .addClass('fixed-top');
      body.removeClass('navbar-static navbar-floating navbar-hidden').addClass('navbar-sticky');
    } else {
      navBarShadow.addClass('d-none');
      if (menuType === 'horizontal-menu') {
        horizontalNavbar.removeClass('d-none floating-nav navbar-static-top').addClass('fixed-top');
      } else {
        navbar.removeClass('d-none floating-nav navbar-static-top container-xxl').addClass('fixed-top');
      }

      body.removeClass('navbar-static navbar-floating navbar-hidden').addClass('navbar-sticky');
    }
    saveSiteSetting('navbarType', 'sticky');
  });

  /***** Layout Width Options *****/
  // Check current Layout width and show selected layout width accordingly
  if (contentWrapper.hasClass('container-xxl') || contentAreaWrapper.hasClass('container-xxl')) {
    $('#layout-width-boxed').prop('checked', true);
  } else {
    $('#layout-width-full').prop('checked', true);
  }

  // Full Width Layout
  $('#layout-width-full').on('click', function () {
    contentWrapper.removeClass('container-xxl p-0');
    contentAreaWrapper.removeClass('container-xxl p-0');
    navbar.removeClass('container-xxl p-0');
    saveSiteSetting('layoutWidth', 'full');
  });
  // Boxed Layout
  $('#layout-width-boxed').on('click', function () {
    contentWrapper.addClass('container-xxl p-0');
    contentAreaWrapper.addClass('container-xxl p-0');
    if (navbar.hasClass('floating-nav')) {
      $('.floating-nav').addClass('container-xxl p-0');
    }
    saveSiteSetting('layoutWidth', 'boxed');
  });

  /***** Footer Type *****/
  // Hides footer
  $('#footer-type-hidden').on('click', function () {
    footer.addClass('d-none');
    body.removeClass('footer-static footer-fixed').addClass('footer-hidden');
    saveSiteSetting('footerType', 'hidden');
  });
  // changes to Static footer
  $('#footer-type-static').on('click', function () {
    body.removeClass('footer-fixed');
    footer.removeClass('d-none').addClass('footer-static');
    body.removeClass('footer-hidden footer-fixed').addClass('footer-static');
    saveSiteSetting('footerType', 'static');
  });
  // changes to Sticky footer
  $('#footer-type-sticky').on('click', function () {
    body.removeClass('footer-static footer-hidden').addClass('footer-fixed');
    footer.removeClass('d-none footer-static');
    saveSiteSetting('footerType', 'sticky');
  });

  // Sync navbar moon/sun dark-mode toggle with saved skin
  $('.nav-link-style').on('click', function () {
    setTimeout(function () {
      var activeSkin = html.hasClass('dark-layout') ? 'dark-layout' : '';
      saveSiteSetting('skin', activeSkin);
      $(".layout-name[data-layout='" + activeSkin + "']").prop('checked', true);
    }, 0);
  });

  // Apply saved site settings on page load
  (function applySavedSettings() {
    var saved = loadSiteSettings();

    if (saved.primaryColor) {
      applyPrimaryColor(saved.primaryColor);
    }

    if (saved.skin !== undefined) {
      var $skinRadio = $(".layout-name[data-layout='" + saved.skin + "']");
      if ($skinRadio.length) {
        $skinRadio.prop('checked', true).trigger('click');
      }
    }

    if (saved.layoutWidth === 'full') {
      $('#layout-width-full').prop('checked', true).trigger('click');
    } else if (saved.layoutWidth === 'boxed') {
      $('#layout-width-boxed').prop('checked', true).trigger('click');
    }

    if (saved.navbarColor !== undefined) {
      var $colorBox = $("#customizer-navbar-colors .color-box[data-navbar-color='" + saved.navbarColor + "']");
      if ($colorBox.length) {
        $colorBox.trigger('click');
      }
    }

    if (saved.navbarType) {
      var $navRadio = $('#nav-type-' + saved.navbarType);
      if ($navRadio.length) {
        $navRadio.prop('checked', true).trigger('click');
      }
    }

    if (saved.footerType) {
      var $footerRadio = $('#footer-type-' + saved.footerType);
      if ($footerRadio.length) {
        $footerRadio.prop('checked', true).trigger('click');
      }
    }
  })();

  // Unison.on('change', function (bp) {
  //   if (menuType === 'horizontal-menu' && flag > 0) {
  //     if (bp.name === 'xl') {
  //       $('#nav-type-floating').trigger('click');
  //     }
  //   }
  //   flag++;
  // });
})(window, document, jQuery);
