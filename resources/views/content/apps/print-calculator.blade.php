@extends('layouts/contentLayoutMaster')

@section('title', 'حاسبة تكلفة الطباعة')

@section('vendor-style')
  <link rel="stylesheet" href="{{ asset('vendors/css/file-uploaders/dropzone.min.css') }}">
@endsection

@section('page-style')
  @vite('resources/scss/base/plugins/forms/form-file-uploader.scss')
  @vite('resources/css/pages/print-calculator.css')
@endsection

@section('content')
<section id="print-calculator-section">
  <div class="row match-height">
    <!-- Inputs Card -->
    <div class="col-lg-7 col-12">
      <div class="card">
        <div class="card-header border-bottom">
          <h4 class="card-title mb-0">
            <i data-feather="printer" class="me-50"></i>
            حساب تكلفة الطباعة بالـ سم²
          </h4>
        </div>
        <div class="card-body pt-2">
          <form id="printCalcForm" onsubmit="return false;">
            <!-- Operation / Invoice Header (Customer & Operation Number) -->
            <div class="row g-1 mb-1">
              <div class="col-md-4 col-12">
                <label class="form-label" for="operationNumber">رقم العملية (الفاتورة)</label>
                <input type="number" step="1" min="1" id="operationNumber" class="form-control" value="{{ $initialState['draft']->operation_number }}" />
              </div>
              <div class="col-md-4 col-12">
                <label class="form-label" for="customerName">اسم العميل</label>
                <input type="text" id="customerName" list="customersDatalist" class="form-control" placeholder="اكتب أو اختر اسم العميل" value="{{ $initialState['draft']->customer->name ?? '' }}" />
                <datalist id="customersDatalist"></datalist>
              </div>
              <div class="col-md-4 col-12">
                <label class="form-label" for="modelCode">كود الموديل</label>
                <input type="text" id="modelCode" class="form-control" placeholder="مثال: MOD-105" value="{{ $initialState['draft']->model_code ?? '' }}" />
              </div>
            </div>

            <div id="ajaxErrorAlert" class="alert alert-danger d-none py-75 px-1 mb-1" role="alert">
              <div class="alert-body" id="ajaxErrorText"></div>
            </div>

            <hr class="my-1" />

            <!-- Print Material & Paper & Meter Settings -->
            <div class="row g-1 mb-1">
              <div class="col-md-3 col-12">
                <label class="form-label" for="printType">خامة / نوع الطباعة</label>
                <div class="input-group">
                  <select id="printType" class="form-select"></select>
                  <button type="button" id="addPrintTypeBtn" class="btn btn-outline-primary px-75" title="إضافة خامة طباعة جديدة">+</button>
                </div>
              </div>

              <div class="col-md-3 col-12">
                <label class="form-label" for="meterPrice">سعر المتر</label>
                <div class="input-group">
                  <input type="number" step="0.01" min="0" id="meterPrice" class="form-control calc-input" value="200" />
                  <span class="input-group-text">ج.م</span>
                </div>
              </div>

              <div class="col-md-3 col-12">
                <label class="form-label" for="paperWidth">عرض الورق</label>
                <div class="input-group">
                  <input type="number" step="0.1" min="1" id="paperWidth" class="form-control calc-input" value="60" />
                  <span class="input-group-text">سم</span>
                </div>
              </div>

              <div class="col-md-3 col-12">
                <label class="form-label" for="wastePercent">نسبة الهدر</label>
                <div class="input-group">
                  <input type="number" step="0.1" min="0" id="wastePercent" class="form-control calc-input" value="10" />
                  <span class="input-group-text">%</span>
                </div>
              </div>
            </div>

            <!-- Inline Add New Printing Material Box (hidden by default) -->
            <div id="newPrintTypeBox" class="border rounded p-1 mb-1 d-none">
              <div class="row g-1 align-items-end">
                <div class="col-md-5 col-12">
                  <label class="form-label" for="newPrintTypeName">اسم خامة الطباعة الجديدة</label>
                  <input type="text" id="newPrintTypeName" class="form-control form-control-sm" placeholder="مثال: جليتر، فويل..." />
                </div>
                <div class="col-md-4 col-8">
                  <label class="form-label" for="newPrintTypePrice">سعر المتر</label>
                  <input type="number" step="0.01" min="0" id="newPrintTypePrice" class="form-control form-control-sm" placeholder="200" />
                </div>
                <div class="col-md-3 col-4 d-flex gap-50">
                  <button type="button" id="saveNewPrintTypeBtn" class="btn btn-sm btn-primary w-100">حفظ</button>
                  <button type="button" id="cancelNewPrintTypeBtn" class="btn btn-sm btn-outline-secondary">×</button>
                </div>
              </div>
            </div>

            <hr class="my-1" />

            <!-- Piece Dimensions -->
            <h6 class="fw-bolder mb-1">مقاس القطعة والكمية</h6>
            <div class="row g-1 mb-1">
              <div class="col-md-4 col-6">
                <label class="form-label" for="pieceLength">الطول (سم)</label>
                <div class="input-group">
                  <input type="number" step="0.1" min="0" id="pieceLength" class="form-control calc-input" placeholder="مثال: 25" value="" />
                  <span class="input-group-text">سم</span>
                </div>
              </div>

              <div class="col-md-4 col-6">
                <label class="form-label" for="pieceWidth">العرض (سم)</label>
                <div class="input-group">
                  <input type="number" step="0.1" min="0" id="pieceWidth" class="form-control calc-input" placeholder="مثال: 15" value="" />
                  <span class="input-group-text">سم</span>
                </div>
              </div>

              <div class="col-md-4 col-6">
                <label class="form-label" for="quantity">الكمية</label>
                <div class="input-group">
                  <input type="number" step="1" min="1" id="quantity" class="form-control calc-input" value="1" />
                  <span class="input-group-text">قطعة</span>
                </div>
              </div>

              <div class="col-12">
                <label class="form-label" for="pieceNotes">ملاحظات (اختياري)</label>
                <textarea id="pieceNotes" class="form-control" rows="2" placeholder="أدخل أي ملاحظات خاصة بالطباعة أو التنفيذ..."></textarea>
              </div>

              <div class="col-12 mt-1">
                <div class="d-flex justify-content-between align-items-center mb-50">
                  <label class="form-label mb-0">صورة الطباعة (اختياري - يدعم السحب والإفلات أو <kbd>Ctrl+V</kbd>)</label>
                  <span id="imageCompressionBadge" class="badge badge-light-info d-none"></span>
                </div>
                <div id="pieceImageDropzone" class="dropzone dropzone-area piece-image-dropzone">
                  <div class="dz-message">اسحب الصورة هنا أو اضغط للاختيار، أو الصقها مباشرة بـ Ctrl+V </div>
                </div>
              </div>
            </div>

            <!-- Roll Width Warning -->
            <div id="rollWidthAlert" class="alert alert-warning d-none py-75 px-1 mb-1" role="alert">
              <div class="alert-body d-flex align-items-center">
                <i data-feather="alert-triangle" class="me-50"></i>
                <span>تنبيه: الطول والعرض كلاهما أكبر من عرض الورق (<span id="alertPaperWidth">60</span> سم).</span>
              </div>
            </div>

            <hr class="my-1" />

            <!-- Pressing (الكبس) Settings -->
            <div class="d-flex justify-content-between align-items-center mb-1">
              <h6 class="fw-bolder mb-0">إعدادات سعر الكبس</h6>
              <div class="form-check form-switch form-check-primary">
                <input type="checkbox" class="form-check-input calc-input" id="enablePress" checked />
                <label class="form-check-label" for="enablePress">تفعيل إضافة الكبس</label>
              </div>
            </div>

            <div id="pressSettingsWrapper" class="row g-1">
              <div class="col-md-3 col-12">
                <label class="form-label" for="pressConditionType">شرط المقاس</label>
                <select id="pressConditionType" class="form-select calc-input">
                  <option value="area" selected>المساحة أكبر من</option>
                  <option value="maxSide">أكبر ضلع أكبر من</option>
                </select>
              </div>

              <div class="col-md-3 col-12">
                <label class="form-label" for="pressThreshold">الحد المتغير</label>
                <div class="input-group">
                  <input type="number" step="0.1" min="0" id="pressThreshold" class="form-control calc-input" value="250" />
                  <span class="input-group-text" id="pressThresholdUnit">سم²</span>
                </div>
              </div>

              <div class="col-md-3 col-12">
                <label class="form-label" for="pressPrice">كبس (أكبر من الحد)</label>
                <div class="input-group">
                  <input type="number" step="0.01" min="0" id="pressPrice" class="form-control calc-input" value="15" />
                  <span class="input-group-text">ج.م</span>
                </div>
              </div>

              <div class="col-md-3 col-12">
                <label class="form-label" for="pressPriceBelow">كبس (أقل من الحد)</label>
                <div class="input-group">
                  <input type="number" step="0.01" min="0" id="pressPriceBelow" class="form-control calc-input" value="1" />
                  <span class="input-group-text">ج.م</span>
                </div>
              </div>
            </div>

            <div class="mt-2 d-flex flex-wrap gap-1">
              <button type="button" id="addToListBtn" class="btn btn-primary">
                <i data-feather="plus" class="me-25"></i>
                إضافة للجدول
              </button>
              <button type="button" id="resetCalcBtn" class="btn btn-outline-secondary">
                <i data-feather="rotate-ccw" class="me-25"></i>
                تصفير المقاس
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Results Card -->
    <div class="col-lg-5 col-12">
      <div class="card">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center">
          <h4 class="card-title mb-0">ملخص تكلفة الطباعة</h4>
          <span id="pressStatusBadge" class="badge rounded-pill badge-light-success">كبس أكبر من الحد</span>
        </div>
        <div class="card-body pt-2">
          <ul class="list-group list-group-flush mb-1">
            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
              <span class="text-muted">نوع الطباعة</span>
              <strong id="resPrintType">DTF</strong>
            </li>
            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
              <span class="text-muted">مساحة المتر الطولي (<span id="resPaperWidth">60</span> × 100)</span>
              <strong id="resMeterArea">6,000 سم²</strong>
            </li>
            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
              <span class="text-muted">سعر الـ 1 سم²</span>
              <strong id="resCm2Price">0.0333 ج.م</strong>
            </li>
            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
              <span class="text-muted">مساحة القطعة</span>
              <strong id="resPieceArea">300 سم²</strong>
            </li>
            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
              <span class="text-muted">سعر الطباعة الأساسي (بدون هدر)</span>
              <strong id="resBaseCost">10.00 ج.م</strong>
            </li>
            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
              <span class="text-muted">نسبة الهدر (<span id="resWastePercent">10</span>%)</span>
              <strong id="resWasteCost" class="text-warning">+ 1.00 ج.م</strong>
            </li>
            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
              <span class="text-muted">سعر الطباعة للقطعة (بعد الهدر)</span>
              <strong id="resPrintWithWaste">11.00 ج.م</strong>
            </li>
            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
              <span class="text-muted">سعر الكبس للقطعة</span>
              <strong id="resPressCost" class="text-info">+ 15.00 ج.م</strong>
            </li>
          </ul>

          <div class="bg-light-primary rounded p-1 mb-1">
            <div class="d-flex justify-content-between align-items-center mb-50">
              <span class="fw-bolder font-medium-1">إجمالي سعر القطعة الواحدة</span>
              <h3 class="text-primary fw-bolder mb-0" id="resUnitTotal">26.00 ج.م</h3>
            </div>
            <div class="d-flex justify-content-between align-items-center">
              <span class="text-muted">الإجمالي للكمية (<span id="resQty">1</span> قطعة)</span>
              <h4 class="fw-bolder mb-0" id="resGrandTotal">26.00 ج.م</h4>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Saved Items Table (Active Draft Invoice) -->
  <div class="row">
    <div class="col-12">
      <div class="card">
        <div class="card-header border-bottom d-flex flex-wrap justify-content-between align-items-center gap-1">
          <h4 class="card-title mb-0">سجل الحسابات المضافة</h4>
          <div class="d-flex flex-wrap gap-50">
            <button type="button" id="newOperationBtn" class="btn btn-sm btn-success">
              <i data-feather="file-plus" class="me-25"></i>
              حفظ وبدء عملية جديدة (+1)
            </button>
            <button type="button" id="clearTableBtn" class="btn btn-sm btn-outline-danger d-none">
              مسح الكل
            </button>
          </div>
        </div>
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>#</th>
                <th>رقم العملية</th>
                <th>اسم العميل</th>
                <th>نوع الطباعة</th>
                <th>المقاس (طول × عرض)</th>
                <th>المساحة</th>
                <th>الكمية</th>
                <th>طباعة + هدر</th>
                <th>الكبس</th>
                <th>سعر القطعة</th>
                <th>الإجمالي</th>
                <th>ملاحظات</th>
                <th>حذف</th>
              </tr>
            </thead>
            <tbody id="calcHistoryBody">
              <tr id="emptyHistoryRow">
                <td colspan="13" class="text-center text-muted py-2">
                  لا توجد عناصر مضافة بعد — اضغط على "إضافة للجدول" لتجميع أكثر من مقاس أو نوع طباعة.
                </td>
              </tr>
            </tbody>
            <tfoot id="calcHistoryFoot" class="d-none">
              <tr class="table-light fw-bolder">
                <td colspan="11" class="text-end">إجمالي الجدول الكلي:</td>
                <td colspan="2" id="tableTotalSum" class="text-primary fs-5">0.00 ج.م</td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
    </div>
  </div>

  <!-- Saved Operations / Invoices History -->
  <div class="row">
    <div class="col-12">
      <div class="card">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center">
          <h4 class="card-title mb-0">سجل الفواتير / العمليات المحفوظة</h4>
          <button type="button" id="clearOperationsBtn" class="btn btn-sm btn-outline-danger d-none">
            مسح السجل
          </button>
        </div>
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>رقم العملية</th>
                <th>اسم العميل</th>
                <th>كود الموديل</th>
                <th>عدد البنود</th>
                <th>الإجمالي</th>
                <th>الإجراءات</th>
              </tr>
            </thead>
            <tbody id="savedOperationsBody">
              <tr id="emptyOperationsRow">
                <td colspan="6" class="text-center text-muted py-2">
                  لا توجد عمليات محفوظة بعد.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</section>
@endsection

@section('vendor-script')
  <script src="{{ asset('vendors/js/file-uploaders/dropzone.min.js') }}"></script>
  <script>
    if (window.Dropzone) {
      window.Dropzone.autoDiscover = false;
    }
  </script>
@endsection

@section('page-script')
<script>
  window.PrintCalculatorConfig = {
    csrfToken: "{{ csrf_token() }}",
    routes: {
      materialsStore: "{{ route('print-calculator.materials.store') }}",
      materialsUpdateBase: "{{ url('/print-calculator/materials') }}",
      draftMeta: "{{ route('print-calculator.draft.meta') }}",
      draftItemsStore: "{{ route('print-calculator.draft.items.store') }}",
      draftItemsClear: "{{ route('print-calculator.draft.items.clear') }}",
      draftItemsDeleteBase: "{{ url('/print-calculator/draft/items') }}",
      draftFinalize: "{{ route('print-calculator.draft.finalize') }}",
      invoicesDeleteBase: "{{ url('/print-calculator/invoices') }}",
      invoicesClear: "{{ route('print-calculator.invoices.clear') }}",
    },
    initialState: @json($initialState),
  };
</script>
@vite('resources/js/pages/print-calculator.js')
@endsection
