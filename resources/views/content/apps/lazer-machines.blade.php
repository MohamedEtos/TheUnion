@extends('layouts/contentLayoutMaster')

@section('title', 'قسم الليزر - الطباعة')

@section('page-style')
  @vite('resources/css/pages/print-machines.css')
@endsection

@section('content')
<section id="print-machines-section">
  <div class="card mb-2">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-1 py-1">
      <div class="d-flex flex-wrap align-items-center gap-1">
        <h4 class="mb-0">أوامر تشغيل ماكينات الليزر - قسم الليزر (Lazer)</h4>
        <span id="queueCountBadge" class="badge rounded-pill badge-light-warning">قيد الانتظار: 0</span>
        <span id="printingCountBadge" class="badge rounded-pill badge-light-success">قيد التشغيل: 0</span>
      </div>
      <div class="d-flex flex-wrap align-items-center gap-50">
        <a href="{{ route('print-machines') }}" class="btn btn-sm btn-outline-secondary">
          قسم DTF
        </a>
        <a href="{{ route('lazer-machines') }}" class="btn btn-sm btn-primary">
          قسم الليزر (Lazer)
        </a>
        <a href="{{ route('press-machines') }}" class="btn btn-sm btn-outline-secondary">
          قسم الكبس
        </a>
        <button type="button" id="refreshOrdersBtn" class="btn btn-sm btn-outline-primary">
          <i data-feather="refresh-cw" class="me-25"></i>
          تحديث
        </button>
      </div>
    </div>
  </div>

  <div id="machineOrdersContainer">
    <div id="emptyOrdersCard" class="card d-none">
      <div class="card-body text-center text-muted py-4">
        لا توجد أوامر تشغيل لقسم الليزر حالياً.
      </div>
    </div>
  </div>
</section>

<!-- Image Preview Modal -->
<div class="modal fade" id="imagePreviewModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="imagePreviewTitle">صورة الطباعة</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body text-center p-2">
        <img src="" alt="صورة الطباعة" id="modalPreviewImg" class="modal-preview-img" />
      </div>
    </div>
  </div>
</div>
@endsection

@section('page-script')
<script>
  window.LazerMachinesConfig = {
    csrfToken: "{{ csrf_token() }}",
    department: "lazer",
    routes: {
      ordersList: "{{ route('lazer-machines.orders') }}",
      itemsBase: "{{ url('/lazer-machines/items') }}",
      ordersBase: "{{ url('/lazer-machines/orders') }}",
    },
    initialOrders: @json($initialOrders),
  };
</script>
@vite('resources/js/pages/lazer-machines.js')
@endsection
