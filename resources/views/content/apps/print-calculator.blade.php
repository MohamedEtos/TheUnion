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
                <input type="number" step="1" min="1" id="operationNumber" class="form-control" value="1" />
              </div>
              <div class="col-md-4 col-12">
                <label class="form-label" for="customerName">اسم العميل</label>
                <input type="text" id="customerName" class="form-control" placeholder="اكتب اسم العميل" />
              </div>
              <div class="col-md-4 col-12">
                <label class="form-label" for="modelCode">كود الموديل</label>
                <input type="text" id="modelCode" class="form-control" placeholder="مثال: MOD-105" />
              </div>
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
            <div id="newPrintTypeBox" class="border rounded p-1 mb-1 bg-light d-none">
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

  <!-- Saved Items Table -->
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
    const STORAGE_KEY = 'theunion_print_calc_settings';
    const PRINT_TYPES_KEY = 'theunion_print_material_types';
    const TABLE_KEY = 'theunion_calc_table_items_v2';
    const OP_META_KEY = 'theunion_operation_meta';
    const OP_LIST_KEY = 'theunion_saved_operations';

    const DEFAULT_PRINT_TYPES = [
      { name: 'DTF', price: 200 },
      { name: 'فينيل', price: 250 },
      { name: 'فوم', price: 300 },
      { name: 'ربر', price: 280 },
      { name: 'سبليميشن', price: 150 },
      { name: 'UV', price: 350 },
    ];

    const els = {
      operationNumber: document.getElementById('operationNumber'),
      customerName: document.getElementById('customerName'),
      modelCode: document.getElementById('modelCode'),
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

    let printTypes = [];
    let savedItems = [];
    let savedOperations = [];

    function loadSettings() {
      try {
        const rawTypes = localStorage.getItem(PRINT_TYPES_KEY);
        printTypes = rawTypes ? JSON.parse(rawTypes) : DEFAULT_PRINT_TYPES.slice();
        if (!Array.isArray(printTypes) || printTypes.length === 0) {
          printTypes = DEFAULT_PRINT_TYPES.slice();
        }
      } catch (e) {
        printTypes = DEFAULT_PRINT_TYPES.slice();
      }

      renderPrintTypeSelect();

      try {
        const raw = localStorage.getItem(STORAGE_KEY);
        if (raw) {
          const data = JSON.parse(raw);
          if (data.selectedPrintType && printTypes.some((t) => t.name === data.selectedPrintType)) {
            els.printType.value = data.selectedPrintType;
          }
          const activeType = printTypes.find((t) => t.name === els.printType.value);
          if (activeType) {
            els.meterPrice.value = activeType.price;
          } else if (data.meterPrice !== undefined) {
            els.meterPrice.value = data.meterPrice;
          }

          if (data.paperWidth !== undefined) els.paperWidth.value = data.paperWidth;
          if (data.wastePercent !== undefined) els.wastePercent.value = data.wastePercent;
          if (data.enablePress !== undefined) els.enablePress.checked = Boolean(data.enablePress);
          if (data.pressConditionType) els.pressConditionType.value = data.pressConditionType;
          if (data.pressThreshold !== undefined) els.pressThreshold.value = data.pressThreshold;
          if (data.pressPrice !== undefined) els.pressPrice.value = data.pressPrice;
          if (data.pressPriceBelow !== undefined) els.pressPriceBelow.value = data.pressPriceBelow;
        } else if (printTypes[0]) {
          els.meterPrice.value = printTypes[0].price;
        }

        const rawTable = localStorage.getItem(TABLE_KEY);
        savedItems = rawTable ? JSON.parse(rawTable) : [];

        const rawMeta = localStorage.getItem(OP_META_KEY);
        if (rawMeta) {
          const meta = JSON.parse(rawMeta);
          if (meta.operationNumber !== undefined) els.operationNumber.value = meta.operationNumber;
          if (meta.customerName !== undefined) els.customerName.value = meta.customerName;
          if (meta.modelCode !== undefined) els.modelCode.value = meta.modelCode;
        }

        const rawOps = localStorage.getItem(OP_LIST_KEY);
        savedOperations = rawOps ? JSON.parse(rawOps) : [];
      } catch (e) {
        savedItems = [];
        savedOperations = [];
      }
    }

    function renderPrintTypeSelect(selectName = null) {
      const currentVal = selectName || els.printType.value;
      els.printType.innerHTML = '';
      printTypes.forEach((type) => {
        const opt = document.createElement('option');
        opt.value = type.name;
        opt.textContent = type.name;
        els.printType.appendChild(opt);
      });
      if (currentVal && printTypes.some((t) => t.name === currentVal)) {
        els.printType.value = currentVal;
      } else if (printTypes[0]) {
        els.printType.value = printTypes[0].name;
      }
    }

    function savePrintTypes() {
      try {
        localStorage.setItem(PRINT_TYPES_KEY, JSON.stringify(printTypes));
      } catch (e) {}
    }

    function saveSettings() {
      try {
        localStorage.setItem(
          STORAGE_KEY,
          JSON.stringify({
            selectedPrintType: els.printType.value,
            meterPrice: els.meterPrice.value,
            paperWidth: els.paperWidth.value,
            wastePercent: els.wastePercent.value,
            enablePress: els.enablePress.checked,
            pressConditionType: els.pressConditionType.value,
            pressThreshold: els.pressThreshold.value,
            pressPrice: els.pressPrice.value,
            pressPriceBelow: els.pressPriceBelow.value,
          })
        );
      } catch (e) {}
    }

    function saveTableItems() {
      try {
        localStorage.setItem(TABLE_KEY, JSON.stringify(savedItems));
      } catch (e) {}
    }

    function saveOperationMeta() {
      try {
        localStorage.setItem(
          OP_META_KEY,
          JSON.stringify({
            operationNumber: els.operationNumber.value,
            customerName: els.customerName.value,
            modelCode: els.modelCode.value,
          })
        );
      } catch (e) {}
    }

    function saveOperationsList() {
      try {
        localStorage.setItem(OP_LIST_KEY, JSON.stringify(savedOperations));
      } catch (e) {}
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
        printType,
        length,
        width,
        pieceArea,
        qty,
        printWithWaste,
        appliedPressCost,
        unitTotal,
        grandTotal,
      };
    }

    function renderTable() {
      if (savedItems.length === 0) {
        els.calcHistoryBody.innerHTML = '';
        els.calcHistoryBody.appendChild(els.emptyHistoryRow);
        els.calcHistoryFoot.classList.add('d-none');
        els.clearTableBtn.classList.add('d-none');
        return;
      }

      els.calcHistoryBody.innerHTML = '';
      let sum = 0;
      const opNumDisplay = (els.operationNumber.value || '1').trim();
      const customerDisplay = (els.customerName.value || '').trim() || '-';

      savedItems.forEach((item, index) => {
        sum += item.grandTotal;
        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td>${index + 1}</td>
          <td class="fw-bolder">#${escapeHtml(opNumDisplay)}</td>
          <td>${escapeHtml(customerDisplay)}</td>
          <td><span class="badge badge-light-primary">${escapeHtml(item.printType || 'DTF')}</span></td>
          <td>${fmt(item.length, 1)} × ${fmt(item.width, 1)} سم</td>
          <td>${fmt(item.pieceArea, 1)} سم²</td>
          <td>${item.qty}</td>
          <td>${fmt(item.printWithWaste)} ج.م</td>
          <td>${fmt(item.appliedPressCost)} ج.م</td>
          <td class="fw-bolder">${fmt(item.unitTotal)} ج.م</td>
          <td class="fw-bolder text-primary">${fmt(item.grandTotal)} ج.م</td>
          <td>
            <button type="button" class="btn btn-sm btn-icon btn-outline-danger remove-row-btn" data-index="${index}">
              ×
            </button>
          </td>
        `;
        els.calcHistoryBody.appendChild(tr);
      });

      els.tableTotalSum.textContent = fmt(sum) + ' ج.م';
      els.calcHistoryFoot.classList.remove('d-none');
      els.clearTableBtn.classList.remove('d-none');
    }

    function renderSavedOperations() {
      if (savedOperations.length === 0) {
        els.savedOperationsBody.innerHTML = '';
        els.savedOperationsBody.appendChild(els.emptyOperationsRow);
        els.clearOperationsBtn.classList.add('d-none');
        return;
      }

      els.savedOperationsBody.innerHTML = '';
      savedOperations.forEach((op, index) => {
        const tr = document.createElement('tr');
        tr.className = 'op-summary-row';
        tr.dataset.index = index;
        tr.style.cursor = 'pointer';
        tr.innerHTML = `
          <td class="fw-bolder">
            <span class="op-chevron me-50 text-muted">▸</span>
            #${escapeHtml(op.operationNumber)}
          </td>
          <td>${escapeHtml(op.customerName || '-')}</td>
          <td>${escapeHtml(op.modelCode || '-')}</td>
          <td>${op.itemsCount}</td>
          <td class="fw-bolder text-primary">${fmt(op.total)} ج.م</td>
          <td>
            <button type="button" class="btn btn-sm btn-icon btn-outline-danger remove-op-btn" data-index="${index}">
              ×
            </button>
          </td>
        `;
        els.savedOperationsBody.appendChild(tr);

        const detailTr = document.createElement('tr');
        detailTr.className = 'op-details-row d-none';
        detailTr.dataset.index = index;

        const items = Array.isArray(op.items) ? op.items : [];
        let detailsHtml = '';
        if (items.length === 0) {
          detailsHtml = `
            <div class="p-1">
              <div class="text-muted small text-center">
                هذه الفاتورة محفوظة بدون بنود تفصيلية — أي فاتورة جديدة تحفظها ستظهر بنودها في جدول مثل "سجل الحسابات المضافة".
              </div>
            </div>
          `;
        } else {
          const rowsHtml = items
            .map(
              (item, i) => `
              <tr>
                <td>${i + 1}</td>
                <td><span class="badge badge-light-primary">${escapeHtml(item.printType || 'DTF')}</span></td>
                <td>${fmt(item.length, 1)} × ${fmt(item.width, 1)} سم</td>
                <td>${fmt(item.pieceArea, 1)} سم²</td>
                <td>${item.qty}</td>
                <td>${fmt(item.printWithWaste)} ج.م</td>
                <td>${fmt(item.appliedPressCost)} ج.م</td>
                <td class="fw-bolder">${fmt(item.unitTotal)} ج.م</td>
                <td class="fw-bolder text-primary">${fmt(item.grandTotal)} ج.م</td>
                <td>
                  <button type="button" class="btn btn-sm btn-icon btn-outline-danger remove-op-item-btn" data-op-index="${index}" data-item-index="${i}">
                    ×
                  </button>
                </td>
              </tr>
            `
            )
            .join('');

          detailsHtml = `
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
                    <td colspan="2" class="text-primary fs-5">${fmt(op.total)} ج.م</td>
                  </tr>
                </tfoot>
              </table>
            </div>
          `;
        }

        detailTr.innerHTML = `<td colspan="6" class="p-0">${detailsHtml}</td>`;
        els.savedOperationsBody.appendChild(detailTr);
      });
      els.clearOperationsBtn.classList.remove('d-none');
    }

    // When print material changes, load its saved meter price
    els.printType.addEventListener('change', () => {
      const selected = printTypes.find((t) => t.name === els.printType.value);
      if (selected) {
        els.meterPrice.value = selected.price;
      }
      saveSettings();
      compute();
    });

    // When meterPrice changes, update the active print material's price too
    els.meterPrice.addEventListener('input', () => {
      const selected = printTypes.find((t) => t.name === els.printType.value);
      if (selected) {
        selected.price = num(els.meterPrice, 0);
        savePrintTypes();
      }
    });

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

    els.saveNewPrintTypeBtn.addEventListener('click', () => {
      const name = els.newPrintTypeName.value.trim();
      const price = num(els.newPrintTypePrice, 200);
      if (!name) return;

      const existing = printTypes.find((t) => t.name === name);
      if (existing) {
        existing.price = price;
      } else {
        printTypes.push({ name, price });
      }
      savePrintTypes();
      renderPrintTypeSelect(name);
      els.meterPrice.value = price;
      els.newPrintTypeBox.classList.add('d-none');
      els.newPrintTypeName.value = '';
      els.newPrintTypePrice.value = '';
      saveSettings();
      compute();
    });

    // All calculation inputs
    document.querySelectorAll('.calc-input').forEach((input) => {
      input.addEventListener('input', () => {
        saveSettings();
        compute();
      });
      input.addEventListener('change', () => {
        saveSettings();
        compute();
      });
    });

    // Add item to table
    els.addToListBtn.addEventListener('click', () => {
      const current = compute();
      if (current.pieceArea <= 0) return;
      savedItems.push(current);
      saveTableItems();
      renderTable();
    });

    // Reset dimensions
    els.resetCalcBtn.addEventListener('click', () => {
      els.pieceLength.value = '';
      els.pieceWidth.value = '';
      els.quantity.value = 1;
      compute();
    });

    // Clear table
    els.clearTableBtn.addEventListener('click', () => {
      savedItems = [];
      saveTableItems();
      renderTable();
    });

    // Delete single row
    els.calcHistoryBody.addEventListener('click', (e) => {
      const btn = e.target.closest('.remove-row-btn');
      if (!btn) return;
      const idx = parseInt(btn.dataset.index, 10);
      savedItems.splice(idx, 1);
      saveTableItems();
      renderTable();
    });

    // Operation meta inputs
    [els.operationNumber, els.customerName, els.modelCode].forEach((el) => {
      el.addEventListener('input', () => {
        saveOperationMeta();
        renderTable();
      });
    });

    // Save current operation and start next (+1 operation number)
    els.newOperationBtn.addEventListener('click', () => {
      const currentNum = Math.max(parseInt(els.operationNumber.value, 10) || 1, 1);
      if (savedItems.length > 0) {
        const total = savedItems.reduce((acc, item) => acc + item.grandTotal, 0);
        savedOperations.unshift({
          operationNumber: currentNum,
          customerName: els.customerName.value.trim(),
          modelCode: els.modelCode.value.trim(),
          itemsCount: savedItems.length,
          total,
          items: savedItems.slice(),
        });
        saveOperationsList();
        renderSavedOperations();
      }

      els.operationNumber.value = currentNum + 1;
      els.customerName.value = '';
      els.modelCode.value = '';
      savedItems = [];
      saveOperationMeta();
      saveTableItems();
      renderTable();
    });

    // Clear saved operations
    els.clearOperationsBtn.addEventListener('click', () => {
      savedOperations = [];
      saveOperationsList();
      renderSavedOperations();
    });

    // Toggle accordion details or delete saved operation / item
    els.savedOperationsBody.addEventListener('click', (e) => {
      const itemDeleteBtn = e.target.closest('.remove-op-item-btn');
      if (itemDeleteBtn) {
        const opIdx = parseInt(itemDeleteBtn.dataset.opIndex, 10);
        const itemIdx = parseInt(itemDeleteBtn.dataset.itemIndex, 10);
        const op = savedOperations[opIdx];
        if (op && Array.isArray(op.items)) {
          op.items.splice(itemIdx, 1);
          op.itemsCount = op.items.length;
          op.total = op.items.reduce((acc, it) => acc + it.grandTotal, 0);
          if (op.items.length === 0) {
            savedOperations.splice(opIdx, 1);
          }
          saveOperationsList();
          renderSavedOperations();
          const detailRow = els.savedOperationsBody.querySelector(`.op-details-row[data-index="${opIdx}"]`);
          const summaryRow = els.savedOperationsBody.querySelector(`.op-summary-row[data-index="${opIdx}"]`);
          if (detailRow && summaryRow) {
            detailRow.classList.remove('d-none');
            const chevron = summaryRow.querySelector('.op-chevron');
            if (chevron) chevron.textContent = '▾';
          }
        }
        return;
      }

      const btn = e.target.closest('.remove-op-btn');
      if (btn) {
        const idx = parseInt(btn.dataset.index, 10);
        savedOperations.splice(idx, 1);
        saveOperationsList();
        renderSavedOperations();
        return;
      }

      const summaryRow = e.target.closest('.op-summary-row');
      if (!summaryRow) return;
      const idx = summaryRow.dataset.index;
      const detailRow = els.savedOperationsBody.querySelector(`.op-details-row[data-index="${idx}"]`);
      const chevron = summaryRow.querySelector('.op-chevron');
      if (detailRow) {
        const isHidden = detailRow.classList.toggle('d-none');
        if (chevron) chevron.textContent = isHidden ? '▸' : '▾';
      }
    });

    loadSettings();
    compute();
    renderTable();
    renderSavedOperations();
  });
</script>
@endsection
