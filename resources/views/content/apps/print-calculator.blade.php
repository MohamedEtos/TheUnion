@extends('layouts/contentLayoutMaster')

@section('title', 'حاسبة تكلفة الطباعة')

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
              <div class="col-md-4 col-12">
                <label class="form-label" for="pieceLength">الطول (سم)</label>
                <div class="input-group">
                  <input type="number" step="0.1" min="0" id="pieceLength" class="form-control calc-input" placeholder="مثال: 25" value="20" />
                  <span class="input-group-text">سم</span>
                </div>
              </div>

              <div class="col-md-4 col-12">
                <label class="form-label" for="pieceWidth">العرض (سم)</label>
                <div class="input-group">
                  <input type="number" step="0.1" min="0" id="pieceWidth" class="form-control calc-input" placeholder="مثال: 15" value="15" />
                  <span class="input-group-text">سم</span>
                </div>
              </div>

              <div class="col-md-4 col-12">
                <label class="form-label" for="quantity">الكمية</label>
                <div class="input-group">
                  <input type="number" step="1" min="1" id="quantity" class="form-control calc-input" value="1" />
                  <span class="input-group-text">قطعة</span>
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
                <th>حذف</th>
              </tr>
            </thead>
            <tbody id="calcHistoryBody">
              <tr id="emptyHistoryRow">
                <td colspan="12" class="text-center text-muted py-2">
                  لا توجد عناصر مضافة بعد — اضغط على "إضافة للجدول" لتجميع أكثر من مقاس أو نوع طباعة.
                </td>
              </tr>
            </tbody>
            <tfoot id="calcHistoryFoot" class="d-none">
              <tr class="table-light fw-bolder">
                <td colspan="10" class="text-end">إجمالي الجدول الكلي:</td>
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
                <th>حذف</th>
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

@section('page-script')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const ROUTES = {
      materialsStore: "{{ route('print-calculator.materials.store') }}",
      materialsUpdateBase: "{{ url('/print-calculator/materials') }}",
      draftMeta: "{{ route('print-calculator.draft.meta') }}",
      draftItemsStore: "{{ route('print-calculator.draft.items.store') }}",
      draftItemsClear: "{{ route('print-calculator.draft.items.clear') }}",
      draftItemsDeleteBase: "{{ url('/print-calculator/draft/items') }}",
      draftFinalize: "{{ route('print-calculator.draft.finalize') }}",
      invoicesDeleteBase: "{{ url('/print-calculator/invoices') }}",
      invoicesClear: "{{ route('print-calculator.invoices.clear') }}",
    };

    let state = @json($initialState);
    let openInvoiceIds = new Set();

    const els = {
      operationNumber: document.getElementById('operationNumber'),
      customerName: document.getElementById('customerName'),
      customersDatalist: document.getElementById('customersDatalist'),
      modelCode: document.getElementById('modelCode'),
      ajaxErrorAlert: document.getElementById('ajaxErrorAlert'),
      ajaxErrorText: document.getElementById('ajaxErrorText'),

      printType: document.getElementById('printType'),
      addPrintTypeBtn: document.getElementById('addPrintTypeBtn'),
      newPrintTypeBox: document.getElementById('newPrintTypeBox'),
      newPrintTypeName: document.getElementById('newPrintTypeName'),
      newPrintTypePrice: document.getElementById('newPrintTypePrice'),
      saveNewPrintTypeBtn: document.getElementById('saveNewPrintTypeBtn'),
      cancelNewPrintTypeBtn: document.getElementById('cancelNewPrintTypeBtn'),

      meterPrice: document.getElementById('meterPrice'),
      paperWidth: document.getElementById('paperWidth'),
      wastePercent: document.getElementById('wastePercent'),
      pieceLength: document.getElementById('pieceLength'),
      pieceWidth: document.getElementById('pieceWidth'),
      quantity: document.getElementById('quantity'),
      enablePress: document.getElementById('enablePress'),
      pressConditionType: document.getElementById('pressConditionType'),
      pressThreshold: document.getElementById('pressThreshold'),
      pressThresholdUnit: document.getElementById('pressThresholdUnit'),
      pressPrice: document.getElementById('pressPrice'),
      pressPriceBelow: document.getElementById('pressPriceBelow'),
      pressSettingsWrapper: document.getElementById('pressSettingsWrapper'),
      rollWidthAlert: document.getElementById('rollWidthAlert'),
      alertPaperWidth: document.getElementById('alertPaperWidth'),

      resPrintType: document.getElementById('resPrintType'),
      resPaperWidth: document.getElementById('resPaperWidth'),
      resMeterArea: document.getElementById('resMeterArea'),
      resCm2Price: document.getElementById('resCm2Price'),
      resPieceArea: document.getElementById('resPieceArea'),
      resBaseCost: document.getElementById('resBaseCost'),
      resWastePercent: document.getElementById('resWastePercent'),
      resWasteCost: document.getElementById('resWasteCost'),
      resPrintWithWaste: document.getElementById('resPrintWithWaste'),
      resPressCost: document.getElementById('resPressCost'),
      resUnitTotal: document.getElementById('resUnitTotal'),
      resQty: document.getElementById('resQty'),
      resGrandTotal: document.getElementById('resGrandTotal'),
      pressStatusBadge: document.getElementById('pressStatusBadge'),

      addToListBtn: document.getElementById('addToListBtn'),
      resetCalcBtn: document.getElementById('resetCalcBtn'),
      clearTableBtn: document.getElementById('clearTableBtn'),
      newOperationBtn: document.getElementById('newOperationBtn'),
      calcHistoryBody: document.getElementById('calcHistoryBody'),
      calcHistoryFoot: document.getElementById('calcHistoryFoot'),
      emptyHistoryRow: document.getElementById('emptyHistoryRow'),
      tableTotalSum: document.getElementById('tableTotalSum'),
      savedOperationsBody: document.getElementById('savedOperationsBody'),
      emptyOperationsRow: document.getElementById('emptyOperationsRow'),
      clearOperationsBtn: document.getElementById('clearOperationsBtn'),
    };

    function showError(msg) {
      if (!msg) {
        els.ajaxErrorAlert.classList.add('d-none');
        els.ajaxErrorText.textContent = '';
        return;
      }
      els.ajaxErrorText.textContent = msg;
      els.ajaxErrorAlert.classList.remove('d-none');
    }

    async function apiRequest(url, method = 'GET', body = null) {
      showError(null);
      const options = {
        method,
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': CSRF_TOKEN,
        },
      };
      if (body !== null) {
        options.body = JSON.stringify(body);
      }
      const res = await fetch(url, options);
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        const firstError = data?.errors ? Object.values(data.errors)[0]?.[0] : data?.message;
        showError(firstError || 'حدث خطأ أثناء الاتصال بالخادم.');
        throw new Error(firstError || 'Request failed');
      }
      return data;
    }

    function applyState(newState, syncMetaInputs = true) {
      state = newState;
      renderCustomersDatalist();
      if (syncMetaInputs && state.draft) {
        els.operationNumber.value = state.draft.operation_number;
        els.customerName.value = state.draft.customer ? state.draft.customer.name : '';
        els.modelCode.value = state.draft.model_code || '';
      }
      renderTable();
      renderSavedOperations();
    }

    function renderCustomersDatalist() {
      els.customersDatalist.innerHTML = '';
      (state.customers || []).forEach((c) => {
        const opt = document.createElement('option');
        opt.value = c.name;
        els.customersDatalist.appendChild(opt);
      });
    }

    function renderPrintTypeSelect(selectName = null) {
      const materials = state.materials || [];
      const currentVal = selectName || els.printType.value;
      els.printType.innerHTML = '';
      materials.forEach((mat) => {
        const opt = document.createElement('option');
        opt.value = mat.name;
        opt.textContent = mat.name;
        els.printType.appendChild(opt);
      });

      const target = materials.find((m) => m.name === currentVal) || materials[0];
      if (target) {
        els.printType.value = target.name;
        els.meterPrice.value = target.meter_price;
        els.paperWidth.value = target.paper_width ?? 60;
      }
    }

    function num(el, fallback = 0) {
      const val = parseFloat(el.value);
      return Number.isFinite(val) && val >= 0 ? val : fallback;
    }

    function fmt(value, decimals = 2) {
      return Number(value).toLocaleString('en-US', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
      });
    }

    function escapeHtml(str) {
      return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
    }

    function compute() {
      const printType = els.printType.value || 'DTF';
      const meterPrice = num(els.meterPrice, 0);
      const paperWidth = Math.max(num(els.paperWidth, 60), 1);
      const wastePercent = num(els.wastePercent, 10);
      const length = num(els.pieceLength, 0);
      const width = num(els.pieceWidth, 0);
      const qty = Math.max(parseInt(els.quantity.value, 10) || 1, 1);

      const meterArea = paperWidth * 100;
      const cm2Price = meterPrice / meterArea;
      const pieceArea = length * width;
      const baseCost = pieceArea * cm2Price;
      const wasteCost = baseCost * (wastePercent / 100);
      const printWithWaste = baseCost + wasteCost;

      const pressEnabled = els.enablePress.checked;
      const conditionType = els.pressConditionType.value;
      const threshold = num(els.pressThreshold, 0);
      const pressPriceAbove = num(els.pressPrice, 0);
      const pressPriceBelow = num(els.pressPriceBelow, 1);

      els.pressThresholdUnit.textContent = conditionType === 'area' ? 'سم²' : 'سم';
      els.pressSettingsWrapper.style.opacity = pressEnabled ? '1' : '0.5';

      const metricValue = conditionType === 'area' ? pieceArea : Math.max(length, width);
      const isAboveThreshold = metricValue > threshold;

      let appliedPressCost = 0;
      if (pressEnabled && pieceArea > 0) {
        appliedPressCost = isAboveThreshold ? pressPriceAbove : pressPriceBelow;
      }

      const unitTotal = printWithWaste + appliedPressCost;
      const grandTotal = unitTotal * qty;

      // Update UI
      els.resPrintType.textContent = printType;
      els.resPaperWidth.textContent = fmt(paperWidth, 0);
      els.resMeterArea.textContent = fmt(meterArea, 0) + ' سم²';
      els.resCm2Price.textContent = fmt(cm2Price, 4) + ' ج.م';
      els.resPieceArea.textContent = fmt(pieceArea, 2) + ' سم²';
      els.resBaseCost.textContent = fmt(baseCost) + ' ج.م';
      els.resWastePercent.textContent = fmt(wastePercent, 1);
      els.resWasteCost.textContent = '+ ' + fmt(wasteCost) + ' ج.م';
      els.resPrintWithWaste.textContent = fmt(printWithWaste) + ' ج.م';
      els.resPressCost.textContent = appliedPressCost > 0 ? '+ ' + fmt(appliedPressCost) + ' ج.م' : '0.00 ج.م';
      els.resUnitTotal.textContent = fmt(unitTotal) + ' ج.م';
      els.resQty.textContent = qty;
      els.resGrandTotal.textContent = fmt(grandTotal) + ' ج.م';

      // Press badge state
      els.pressStatusBadge.className = 'badge rounded-pill';
      if (!pressEnabled) {
        els.pressStatusBadge.classList.add('badge-light-secondary');
        els.pressStatusBadge.textContent = 'الكبس معطل';
      } else if (pieceArea <= 0) {
        els.pressStatusBadge.classList.add('badge-light-secondary');
        els.pressStatusBadge.textContent = 'أدخل المقاس';
      } else if (isAboveThreshold) {
        els.pressStatusBadge.classList.add('badge-light-success');
        els.pressStatusBadge.textContent = `كبس أكبر من الحد (+${fmt(appliedPressCost)})`;
      } else {
        els.pressStatusBadge.classList.add('badge-light-info');
        els.pressStatusBadge.textContent = `كبس أقل من الحد (+${fmt(appliedPressCost)})`;
      }

      // Roll width warning
      els.alertPaperWidth.textContent = fmt(paperWidth, 0);
      if (length > paperWidth && width > paperWidth) {
        els.rollWidthAlert.classList.remove('d-none');
      } else {
        els.rollWidthAlert.classList.add('d-none');
      }

      return {
        print_type: printType,
        meter_price: meterPrice,
        paper_width: paperWidth,
        waste_percent: wastePercent,
        length,
        width,
        piece_area: pieceArea,
        quantity: qty,
        print_with_waste: printWithWaste,
        press_cost: appliedPressCost,
        unit_total: unitTotal,
        grand_total: grandTotal,
      };
    }

    function renderTable() {
      const draft = state.draft || { items: [], total: 0 };
      const items = draft.items || [];

      if (items.length === 0) {
        els.calcHistoryBody.innerHTML = '';
        els.calcHistoryBody.appendChild(els.emptyHistoryRow);
        els.calcHistoryFoot.classList.add('d-none');
        els.clearTableBtn.classList.add('d-none');
        return;
      }

      els.calcHistoryBody.innerHTML = '';
      const opNumDisplay = els.operationNumber.value || draft.operation_number;
      const customerDisplay = (els.customerName.value || '').trim() || '-';

      items.forEach((item, index) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td>${index + 1}</td>
          <td class="fw-bolder">#${escapeHtml(opNumDisplay)}</td>
          <td>${escapeHtml(customerDisplay)}</td>
          <td><span class="badge badge-light-primary">${escapeHtml(item.print_type)}</span></td>
          <td>${fmt(item.length, 1)} × ${fmt(item.width, 1)} سم</td>
          <td>${fmt(item.piece_area, 1)} سم²</td>
          <td>${item.quantity}</td>
          <td>${fmt(item.print_with_waste)} ج.م</td>
          <td>${fmt(item.press_cost)} ج.م</td>
          <td class="fw-bolder">${fmt(item.unit_total)} ج.م</td>
          <td class="fw-bolder text-primary">${fmt(item.grand_total)} ج.م</td>
          <td>
            <button type="button" class="btn btn-sm btn-icon btn-outline-danger remove-row-btn" data-item-id="${item.id}">
              ×
            </button>
          </td>
        `;
        els.calcHistoryBody.appendChild(tr);
      });

      els.tableTotalSum.textContent = fmt(draft.total) + ' ج.م';
      els.calcHistoryFoot.classList.remove('d-none');
      els.clearTableBtn.classList.remove('d-none');
    }

    function renderSavedOperations() {
      const invoices = state.savedInvoices || [];
      if (invoices.length === 0) {
        els.savedOperationsBody.innerHTML = '';
        els.savedOperationsBody.appendChild(els.emptyOperationsRow);
        els.clearOperationsBtn.classList.add('d-none');
        return;
      }

      els.savedOperationsBody.innerHTML = '';
      invoices.forEach((inv) => {
        const isOpen = openInvoiceIds.has(inv.id);
        const items = Array.isArray(inv.items) ? inv.items : [];
        const customerName = inv.customer ? inv.customer.name : '-';

        const tr = document.createElement('tr');
        tr.className = 'op-summary-row';
        tr.dataset.invoiceId = inv.id;
        tr.style.cursor = 'pointer';
        tr.innerHTML = `
          <td class="fw-bolder">
            <span class="op-chevron me-50 text-muted">${isOpen ? '▾' : '▸'}</span>
            #${escapeHtml(inv.operation_number)}
          </td>
          <td>${escapeHtml(customerName)}</td>
          <td>${escapeHtml(inv.model_code || '-')}</td>
          <td>${items.length}</td>
          <td class="fw-bolder text-primary">${fmt(inv.total)} ج.م</td>
          <td>
            <button type="button" class="btn btn-sm btn-icon btn-outline-danger remove-op-btn" data-invoice-id="${inv.id}">
              ×
            </button>
          </td>
        `;
        els.savedOperationsBody.appendChild(tr);

        const detailTr = document.createElement('tr');
        detailTr.className = 'op-details-row' + (isOpen ? '' : ' d-none');
        detailTr.dataset.invoiceId = inv.id;

        const rowsHtml = items
          .map(
            (item, i) => `
            <tr>
              <td>${i + 1}</td>
              <td><span class="badge badge-light-primary">${escapeHtml(item.print_type)}</span></td>
              <td>${fmt(item.length, 1)} × ${fmt(item.width, 1)} سم</td>
              <td>${fmt(item.piece_area, 1)} سم²</td>
              <td>${item.quantity}</td>
              <td>${fmt(item.print_with_waste)} ج.م</td>
              <td>${fmt(item.press_cost)} ج.م</td>
              <td class="fw-bolder">${fmt(item.unit_total)} ج.م</td>
              <td class="fw-bolder text-primary">${fmt(item.grand_total)} ج.م</td>
              <td>
                <button type="button" class="btn btn-sm btn-icon btn-outline-danger remove-op-item-btn" data-invoice-id="${inv.id}" data-item-id="${item.id}">
                  ×
                </button>
              </td>
            </tr>
          `
          )
          .join('');

        const detailsHtml = `
          <div class="table-responsive">
            <table class="table table-hover mb-0">
              <thead>
                <tr>
                  <th>#</th>
                  <th>نوع الطباعة</th>
                  <th>المقاس (طول × عرض)</th>
                  <th>المساحة</th>
                  <th>الكمية</th>
                  <th>طباعة + هدر</th>
                  <th>الكبس</th>
                  <th>سعر القطعة</th>
                  <th>الإجمالي</th>
                  <th>حذف</th>
                </tr>
              </thead>
              <tbody>${rowsHtml}</tbody>
              <tfoot>
                <tr class="table-light fw-bolder">
                  <td colspan="8" class="text-end">إجمالي الجدول الكلي:</td>
                  <td colspan="2" class="text-primary fs-5">${fmt(inv.total)} ج.م</td>
                </tr>
              </tfoot>
            </table>
          </div>
        `;

        detailTr.innerHTML = `<td colspan="6" class="p-0">${detailsHtml}</td>`;
        els.savedOperationsBody.appendChild(detailTr);
      });
      els.clearOperationsBtn.classList.remove('d-none');
    }

    // Print material change
    els.printType.addEventListener('change', () => {
      const selected = (state.materials || []).find((m) => m.name === els.printType.value);
      if (selected) {
        els.meterPrice.value = selected.meter_price;
        els.paperWidth.value = selected.paper_width ?? 60;
      }
      compute();
    });

    // Save updated meter price & paper width for selected material to DB (debounced)
    let materialUpdateTimer = null;
    function syncSelectedMaterialToDb() {
      const selected = (state.materials || []).find((m) => m.name === els.printType.value);
      if (!selected) return;
      const newPrice = num(els.meterPrice, 0);
      const newPaperWidth = Math.max(num(els.paperWidth, 60), 1);
      selected.meter_price = newPrice;
      selected.paper_width = newPaperWidth;
      clearTimeout(materialUpdateTimer);
      materialUpdateTimer = setTimeout(async () => {
        try {
          const data = await apiRequest(`${ROUTES.materialsUpdateBase}/${selected.id}`, 'PUT', {
            meter_price: newPrice,
            paper_width: newPaperWidth,
          });
          state.materials = data.materials;
        } catch (e) {}
      }, 450);
    }

    els.meterPrice.addEventListener('input', syncSelectedMaterialToDb);
    els.paperWidth.addEventListener('input', syncSelectedMaterialToDb);

    // Add new printing material inline toggle
    els.addPrintTypeBtn.addEventListener('click', () => {
      els.newPrintTypeBox.classList.toggle('d-none');
      els.newPrintTypeName.focus();
    });

    els.cancelNewPrintTypeBtn.addEventListener('click', () => {
      els.newPrintTypeBox.classList.add('d-none');
      els.newPrintTypeName.value = '';
      els.newPrintTypePrice.value = '';
    });

    els.saveNewPrintTypeBtn.addEventListener('click', async () => {
      const name = els.newPrintTypeName.value.trim();
      const price = num(els.newPrintTypePrice, 200);
      if (!name) return;

      try {
        const data = await apiRequest(ROUTES.materialsStore, 'POST', {
          name,
          meter_price: price,
          paper_width: Math.max(num(els.paperWidth, 60), 1),
        });
        state.materials = data.materials;
        renderPrintTypeSelect(data.material.name);
        els.newPrintTypeBox.classList.add('d-none');
        els.newPrintTypeName.value = '';
        els.newPrintTypePrice.value = '';
        compute();
      } catch (e) {}
    });

    // Live calculation preview
    document.querySelectorAll('.calc-input').forEach((input) => {
      input.addEventListener('input', compute);
      input.addEventListener('change', compute);
    });

    // Sync operation meta (operation_number, customer_name, model_code) with DB
    let metaTimer = null;
    function syncMetaToServer() {
      clearTimeout(metaTimer);
      metaTimer = setTimeout(async () => {
        try {
          const data = await apiRequest(ROUTES.draftMeta, 'POST', {
            operation_number: Math.max(parseInt(els.operationNumber.value, 10) || 1, 1),
            customer_name: els.customerName.value.trim() || null,
            model_code: els.modelCode.value.trim() || null,
          });
          applyState(data, false);
        } catch (e) {}
      }, 450);
    }

    [els.operationNumber, els.customerName, els.modelCode].forEach((el) => {
      el.addEventListener('input', () => {
        renderTable();
        syncMetaToServer();
      });
    });

    // Add calculated item to draft invoice in DB
    els.addToListBtn.addEventListener('click', async () => {
      const current = compute();
      if (current.piece_area <= 0) return;

      try {
        const data = await apiRequest(ROUTES.draftItemsStore, 'POST', {
          ...current,
          operation_number: Math.max(parseInt(els.operationNumber.value, 10) || 1, 1),
          customer_name: els.customerName.value.trim() || null,
          model_code: els.modelCode.value.trim() || null,
        });
        applyState(data, true);
      } catch (e) {}
    });

    // Reset dimensions
    els.resetCalcBtn.addEventListener('click', () => {
      els.pieceLength.value = '';
      els.pieceWidth.value = '';
      els.quantity.value = 1;
      compute();
    });

    // Clear draft items in DB
    els.clearTableBtn.addEventListener('click', async () => {
      try {
        const data = await apiRequest(ROUTES.draftItemsClear, 'DELETE');
        applyState(data, false);
      } catch (e) {}
    });

    // Delete single item from draft invoice in DB
    els.calcHistoryBody.addEventListener('click', async (e) => {
      const btn = e.target.closest('.remove-row-btn');
      if (!btn) return;
      const itemId = btn.dataset.itemId;
      try {
        const data = await apiRequest(`${ROUTES.draftItemsDeleteBase}/${itemId}`, 'DELETE');
        applyState(data, false);
      } catch (e) {}
    });

    // Finalize current draft invoice & start next (+1 operation number)
    els.newOperationBtn.addEventListener('click', async () => {
      try {
        const data = await apiRequest(ROUTES.draftFinalize, 'POST', {
          operation_number: Math.max(parseInt(els.operationNumber.value, 10) || 1, 1),
          customer_name: els.customerName.value.trim() || null,
          model_code: els.modelCode.value.trim() || null,
        });
        applyState(data, true);
      } catch (e) {}
    });

    // Clear all saved invoices in DB
    els.clearOperationsBtn.addEventListener('click', async () => {
      try {
        const data = await apiRequest(ROUTES.invoicesClear, 'DELETE');
        openInvoiceIds.clear();
        applyState(data, false);
      } catch (e) {}
    });

    // Saved invoices accordion & delete actions
    els.savedOperationsBody.addEventListener('click', async (e) => {
      const itemDeleteBtn = e.target.closest('.remove-op-item-btn');
      if (itemDeleteBtn) {
        const invoiceId = parseInt(itemDeleteBtn.dataset.invoiceId, 10);
        const itemId = itemDeleteBtn.dataset.itemId;
        openInvoiceIds.add(invoiceId);
        try {
          const data = await apiRequest(`${ROUTES.draftItemsDeleteBase}/${itemId}`, 'DELETE');
          applyState(data, false);
        } catch (err) {}
        return;
      }

      const deleteOpBtn = e.target.closest('.remove-op-btn');
      if (deleteOpBtn) {
        const invoiceId = parseInt(deleteOpBtn.dataset.invoiceId, 10);
        openInvoiceIds.delete(invoiceId);
        try {
          const data = await apiRequest(`${ROUTES.invoicesDeleteBase}/${invoiceId}`, 'DELETE');
          applyState(data, false);
        } catch (err) {}
        return;
      }

      const summaryRow = e.target.closest('.op-summary-row');
      if (!summaryRow) return;
      const invoiceId = parseInt(summaryRow.dataset.invoiceId, 10);
      const detailRow = els.savedOperationsBody.querySelector(`.op-details-row[data-invoice-id="${invoiceId}"]`);
      const chevron = summaryRow.querySelector('.op-chevron');
      if (detailRow) {
        const isHidden = detailRow.classList.toggle('d-none');
        if (isHidden) {
          openInvoiceIds.delete(invoiceId);
        } else {
          openInvoiceIds.add(invoiceId);
        }
        if (chevron) chevron.textContent = isHidden ? '▸' : '▾';
      }
    });

    renderPrintTypeSelect();
    applyState(state, true);
    compute();
  });
</script>
@endsection
