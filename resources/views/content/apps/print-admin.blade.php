@extends('layouts/contentLayoutMaster')

@section('title', 'متابعة الأوردرات - الأدمن')

@section('page-style')
  @vite('resources/css/pages/print-machines.css')
@endsection

@section('content')
<section id="print-admin-section">
  <!-- Summary Cards -->
  <div class="row match-height mb-1">
    <div class="col-lg-3 col-sm-6 col-12">
      <div class="card">
        <div class="card-body d-flex justify-content-between align-items-center">
          <div>
            <h3 id="adminTotalOrders" class="fw-bolder mb-25">0</h3>
            <span class="text-muted">إجمالي الأوردرات</span>
          </div>
          <div class="avatar bg-light-primary p-50">
            <span class="avatar-content"><i data-feather="layers" class="font-medium-4"></i></span>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-3 col-sm-6 col-12">
      <div class="card">
        <div class="card-body d-flex justify-content-between align-items-center">
          <div>
            <h3 id="adminActiveOrders" class="fw-bolder text-warning mb-25">0</h3>
            <span class="text-muted">جاري العمل عليها</span>
          </div>
          <div class="avatar bg-light-warning p-50">
            <span class="avatar-content"><i data-feather="clock" class="font-medium-4"></i></span>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-3 col-sm-6 col-12">
      <div class="card">
        <div class="card-body d-flex justify-content-between align-items-center">
          <div>
            <h3 id="adminCompletedOrders" class="fw-bolder text-primary mb-25">0</h3>
            <span class="text-muted">مكتملة بالكامل</span>
          </div>
          <div class="avatar bg-light-primary p-50">
            <span class="avatar-content"><i data-feather="check-circle" class="font-medium-4"></i></span>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-3 col-sm-6 col-12">
      <div class="card">
        <div class="card-body d-flex justify-content-between align-items-center">
          <div>
            <h3 id="adminTotalQuantity" class="fw-bolder text-info mb-25">0</h3>
            <span class="text-muted small">
              منتهي: <strong id="adminDoneQty" class="text-primary">0</strong> |
              جاري: <strong id="adminPendingQty" class="text-warning">0</strong>
            </span>
          </div>
          <div class="avatar bg-light-info p-50">
            <span class="avatar-content"><i data-feather="package" class="font-medium-4"></i></span>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Filters -->
  <div class="card mb-2">
    <div class="card-body py-1">
      <div class="row g-1 align-items-center">
        <div class="col-md-4 col-12">
          <input
            type="text"
            id="adminSearchInput"
            class="form-control"
            placeholder="ابحث برقم العملية أو اسم العميل أو الموديل..."
          />
        </div>
        <div class="col-md-3 col-6">
          <select id="adminStatusFilter" class="form-select">
            <option value="all" selected>كل الحالات</option>
            <option value="active">جاري العمل عليها</option>
            <option value="in_queue">قيد الانتظار</option>
            <option value="printing">قيد التشغيل</option>
            <option value="completed">مكتملة بالكامل</option>
          </select>
        </div>
        <div class="col-md-3 col-6">
          <select id="adminPerPageSelect" class="form-select">
            <option value="5" selected>عرض 5 أوردرات</option>
            <option value="10">عرض 10 أوردرات</option>
            <option value="25">عرض 25 أوردر</option>
            <option value="50">عرض 50 أوردر</option>
            <option value="all">عرض الكل</option>
          </select>
        </div>
        <div class="col-md-2 col-12 d-flex justify-content-md-end gap-50">
          <button type="button" id="adminRefreshBtn" class="btn btn-outline-primary w-100 w-md-auto">
            <i data-feather="refresh-cw" class="me-25"></i>
            تحديث
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Orders List -->
  <div id="adminOrdersContainer">
    <div id="adminEmptyOrdersCard" class="card d-none">
      <div class="card-body text-center text-muted py-4">
        لا توجد أوردرات مطابقة للبحث.
      </div>
    </div>
  </div>

  <!-- Pagination -->
  <div id="adminPaginationWrapper" class="card mt-1 d-none">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-1 py-1">
      <span id="adminPaginationInfo" class="text-muted small"></span>
      <nav aria-label="Orders pagination">
        <ul id="adminPaginationList" class="pagination pagination-sm mb-0"></ul>
      </nav>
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
  window.PrintAdminConfig = {
    routes: {
      ordersList: "{{ route('print-admin.orders') }}",
    },
    initialOrders: @json($initialOrders),
  };
</script>
@vite('resources/js/pages/print-admin.js')
@endsection
