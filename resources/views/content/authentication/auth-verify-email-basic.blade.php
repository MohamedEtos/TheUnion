@extends('layouts/fullLayoutMaster')

@section('title', 'Verify Email Basic')

@section('page-style')
  @vite('resources/scss/base/pages/authentication.scss')
@endsection

@section('content')
<div class="auth-wrapper auth-basic px-2">
  <div class="auth-inner my-2">
    <!-- verify email basic -->
    <div class="card mb-0">
      <div class="card-body">
        <a href="#" class="brand-logo">
          <img src="{{ asset('images/logo/logo.svg') }}" alt="TheUnion" style="height: 42px; width: auto; max-width: 100%; object-fit: contain;" />
          <h2 class="brand-text text-primary ms-1">Vuexy</h2>
        </a>

        <h2 class="card-title fw-bolder mb-1">Verify your email ✉️</h2>
        <p class="card-text mb-2">
          We've sent a link to your email address: <span class="fw-bolder">hello@pixinvent.com</span> Please follow the
          link inside to continue.
        </p>

        <a href="{{asset('/')}}" class="btn btn-primary w-100">Skip for now</a>

        <p class="text-center mt-2">
          <span>Didn't receive an email? </span><a href="Javascript:void(0)"><span>&nbsp;Resend</span></a>
        </p>
      </div>
    </div>
    <!-- / verify email basic -->
  </div>
</div>
@endsection
