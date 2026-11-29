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
            <!-- Paper & Meter Settings -->
            <div class="row g-1 mb-1">
              <div class="col-md-4 col-12">
                <label class="form-label" for="meterPrice">سعر المتر</label>
                <div class="input-group">
                  <input type="number" step="0.01" min="0" id="meterPrice" class="form-control calc-input" value="200" />
                  <span class="input-group-text">ج.م</span>
                </div>
                <small class="text-muted">سعر المتر الطولي للرول</small>
              </div>

              <div class="col-md-4 col-12">
                <label class="form-label" for="paperWidth">عرض الورق (الرول)</label>
                <div class="input-group">
                  <input type="number" step="0.1" min="1" id="paperWidth" class="form-control calc-input" value="60" />
                  <span class="input-group-text">سم</span>
                </div>
                <small class="text-muted">الافتراضي 60 سم</small>
              </div>

              <div class="col-md-4 col-12">
                <label class="form-label" for="wastePercent">نسبة الهدر</label>
                <div class="input-group">
                  <input type="number" step="0.1" min="0" id="wastePercent" class="form-control calc-input" value="10" />
                  <span class="input-group-text">%</span>
                </div>
                <small class="text-muted">تُضاف على سعر كل قطعة</small>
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
              <div class="col-md-4 col-12">
                <label class="form-label" for="pressConditionType">شرط المقاس</label>
                <select id="pressConditionType" class="form-select calc-input">
                  <option value="area" selected>المساحة أكبر من (سم²)</option>
                  <option value="maxSide">أكبر ضلع أكبر من (سم)</option>
                </select>
              </div>

              <div class="col-md-4 col-12">
                <label class="form-label" for="pressThreshold">الحد المتغير</label>
                <div class="input-group">
                  <input type="number" step="0.1" min="0" id="pressThreshold" class="form-control calc-input" value="250" />
                  <span class="input-group-text" id="pressThresholdUnit">سم²</span>
                </div>
              </div>

              <div class="col-md-4 col-12">
                <label class="form-label" for="pressPrice">سعر الكبس للقطعة</label>
                <div class="input-group">
                  <input type="number" step="0.01" min="0" id="pressPrice" class="form-control calc-input" value="15" />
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
          <h4 class="card-title mb-0">ملخص التكلفة</h4>
          <span id="pressStatusBadge" class="badge rounded-pill badge-light-success">الكبس مضاف</span>
        </div>
        <div class="card-body pt-2">
          <ul class="list-group list-group-flush mb-1">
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

          <div class="bg-light-primary rounded p-150 p-1 mb-1">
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

  <!-- Saved Items Comparison Table -->
  <div class="row">
    <div class="col-12">
      <div class="card">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center">
          <h4 class="card-title mb-0">سجل الحسابات المضافة</h4>
          <button type="button" id="clearTableBtn" class="btn btn-sm btn-outline-danger d-none">
            مسح الكل
          </button>
        </div>
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>#</th>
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
                <td colspan="9" class="text-center text-muted py-2">
                  لا توجد عناصر مضافة بعد — اضغط على "إضافة للجدول" لتجميع أكثر من مقاس.
                </td>
              </tr>
            </tbody>
            <tfoot id="calcHistoryFoot" class="d-none">
              <tr class="table-light fw-bolder">
                <td colspan="7" class="text-end">إجمالي الجدول الكلي:</td>
                <td colspan="2" id="tableTotalSum" class="text-primary">0.00 ج.م</td>
              </tr>
            </tfoot>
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

    const els = {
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
      pressSettingsWrapper: document.getElementById('pressSettingsWrapper'),
      rollWidthAlert: document.getElementById('rollWidthAlert'),
      alertPaperWidth: document.getElementById('alertPaperWidth'),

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
      calcHistoryBody: document.getElementById('calcHistoryBody'),
      calcHistoryFoot: document.getElementById('calcHistoryFoot'),
      emptyHistoryRow: document.getElementById('emptyHistoryRow'),
      tableTotalSum: document.getElementById('tableTotalSum'),
    };

    let savedItems = [];

    function loadSettings() {
      try {
        const raw = localStorage.getItem(STORAGE_KEY);
        if (!raw) return;
        const data = JSON.parse(raw);
        if (data.meterPrice !== undefined) els.meterPrice.value = data.meterPrice;
        if (data.paperWidth !== undefined) els.paperWidth.value = data.paperWidth;
        if (data.wastePercent !== undefined) els.wastePercent.value = data.wastePercent;
        if (data.enablePress !== undefined) els.enablePress.checked = Boolean(data.enablePress);
        if (data.pressConditionType) els.pressConditionType.value = data.pressConditionType;
        if (data.pressThreshold !== undefined) els.pressThreshold.value = data.pressThreshold;
        if (data.pressPrice !== undefined) els.pressPrice.value = data.pressPrice;
      } catch (e) {
        // Ignore invalid localStorage data
      }
    }

    function saveSettings() {
      try {
        localStorage.setItem(
          STORAGE_KEY,
          JSON.stringify({
            meterPrice: els.meterPrice.value,
            paperWidth: els.paperWidth.value,
            wastePercent: els.wastePercent.value,
            enablePress: els.enablePress.checked,
            pressConditionType: els.pressConditionType.value,
            pressThreshold: els.pressThreshold.value,
            pressPrice: els.pressPrice.value,
          })
        );
      } catch (e) {
        // Ignore storage errors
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

    function compute() {
      const meterPrice = num(els.meterPrice, 0);
      const paperWidth = Math.max(num(els.paperWidth, 60), 1);
      const wastePercent = num(els.wastePercent, 10);
      const length = num(els.pieceLength, 0);
      const width = num(els.pieceWidth, 0);
      const qty = Math.max(parseInt(els.quantity.value, 10) || 1, 1);

      const meterArea = paperWidth * 100; // 1 meter = 100 cm * roll width
      const cm2Price = meterPrice / meterArea;
      const pieceArea = length * width;
      const baseCost = pieceArea * cm2Price;
      const wasteCost = baseCost * (wastePercent / 100);
      const printWithWaste = baseCost + wasteCost;

      const pressEnabled = els.enablePress.checked;
      const conditionType = els.pressConditionType.value;
      const threshold = num(els.pressThreshold, 0);
      const pressPrice = num(els.pressPrice, 0);

      els.pressThresholdUnit.textContent = conditionType === 'area' ? 'سم²' : 'سم';
      els.pressSettingsWrapper.style.opacity = pressEnabled ? '1' : '0.5';

      const metricValue = conditionType === 'area' ? pieceArea : Math.max(length, width);
      const pressApplied = pressEnabled && pieceArea > 0 && metricValue > threshold;
      const appliedPressCost = pressApplied ? pressPrice : 0;

      const unitTotal = printWithWaste + appliedPressCost;
      const grandTotal = unitTotal * qty;

      // Update UI
      els.resPaperWidth.textContent = fmt(paperWidth, 0);
      els.resMeterArea.textContent = fmt(meterArea, 0) + ' سم²';
      els.resCm2Price.textContent = fmt(cm2Price, 4) + ' ج.م';
      els.resPieceArea.textContent = fmt(pieceArea, 2) + ' سم²';
      els.resBaseCost.textContent = fmt(baseCost) + ' ج.م';
      els.resWastePercent.textContent = fmt(wastePercent, 1);
      els.resWasteCost.textContent = '+ ' + fmt(wasteCost) + ' ج.م';
      els.resPrintWithWaste.textContent = fmt(printWithWaste) + ' ج.م';
      els.resPressCost.textContent = pressApplied ? '+ ' + fmt(appliedPressCost) + ' ج.م' : '0.00 ج.م';
      els.resUnitTotal.textContent = fmt(unitTotal) + ' ج.م';
      els.resQty.textContent = qty;
      els.resGrandTotal.textContent = fmt(grandTotal) + ' ج.م';

      // Press badge state
      els.pressStatusBadge.className = 'badge rounded-pill';
      if (!pressEnabled) {
        els.pressStatusBadge.classList.add('badge-light-secondary');
        els.pressStatusBadge.textContent = 'الكبس معطل';
      } else if (pressApplied) {
        els.pressStatusBadge.classList.add('badge-light-success');
        els.pressStatusBadge.textContent = 'تم إضافة الكبس';
      } else {
        els.pressStatusBadge.classList.add('badge-light-warning');
        els.pressStatusBadge.textContent = 'أقل من حد الكبس';
      }

      // Roll width warning if both sides exceed paper width
      els.alertPaperWidth.textContent = fmt(paperWidth, 0);
      if (length > paperWidth && width > paperWidth) {
        els.rollWidthAlert.classList.remove('d-none');
      } else {
        els.rollWidthAlert.classList.add('d-none');
      }

      return {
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

      savedItems.forEach((item, index) => {
        sum += item.grandTotal;
        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td>${index + 1}</td>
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

    els.addToListBtn.addEventListener('click', () => {
      const current = compute();
      if (current.pieceArea <= 0) return;
      savedItems.push(current);
      renderTable();
    });

    els.resetCalcBtn.addEventListener('click', () => {
      els.pieceLength.value = '';
      els.pieceWidth.value = '';
      els.quantity.value = 1;
      compute();
    });

    els.clearTableBtn.addEventListener('click', () => {
      savedItems = [];
      renderTable();
    });

    els.calcHistoryBody.addEventListener('click', (e) => {
      const btn = e.target.closest('.remove-row-btn');
      if (!btn) return;
      const idx = parseInt(btn.dataset.index, 10);
      savedItems.splice(idx, 1);
      renderTable();
    });

    loadSettings();
    compute();
  });
</script>
@endsection
